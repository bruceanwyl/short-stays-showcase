"use client";

import { useEffect, useMemo, useRef, useState } from "react";
import {
  ChevronLeft,
  ChevronRight,
  RefreshCw,
  CalendarDays,
} from "lucide-react";
import { Button } from "@/components/ui/button";
import { api, day, type CalendarDay, type CalendarResponse } from "@/lib/api";

const parse = (ymd: string) => new Date(ymd + "T12:00:00Z");
const date = (d: Date) => d.toISOString().slice(0, 10);
const addDays = (ymd: string, n: number) => {
  const d = parse(ymd);
  d.setUTCDate(d.getUTCDate() + n);
  return date(d);
};
const month = (ymd: string, n = 0) => {
  const d = parse(ymd);
  d.setUTCDate(1);
  d.setUTCMonth(d.getUTCMonth() + n);
  return date(d);
};
const count = (a: string, b: string) =>
  Math.round((parse(b).getTime() - parse(a).getTime()) / 86400000);
const human = (ymd: string) =>
  new Intl.DateTimeFormat("en-GB", {
    day: "numeric",
    month: "short",
    year: "numeric",
    timeZone: "UTC",
  }).format(parse(ymd));
const title = (ymd: string) =>
  new Intl.DateTimeFormat("en-GB", {
    month: "short",
    year: "numeric",
    timeZone: "UTC",
  }).format(parse(ymd));
const weekdays = ["Mon", "Tue", "Wed", "Thu", "Fri", "Sat", "Sun"];

function cells(anchor: string): (string | null)[] {
  const first = parse(anchor),
    leading = (first.getUTCDay() + 6) % 7,
    last = Number(addDays(month(anchor, 1), -1).slice(8));
  const result: (string | null)[] = Array(leading).fill(null);
  for (let i = 1; i <= last; i++) {
    result.push(addDays(anchor, i - 1));
  }
  while (result.length % 7 !== 0) {
    result.push(null);
  }
  return result;
}
function reason(
  map: Map<string, CalendarDay>,
  start: string,
  end: string,
): string | null {
  const first = map.get(start),
    last = map.get(end);
  if (!first?.can_check_in) {
    return first?.closed_to_arrival
      ? "Closed to arrival on this date."
      : "This arrival date is unavailable.";
  }
  const nights = count(start, end);
  if (nights < first.min_stay) {
    return "Minimum stay for this arrival is " + first.min_stay + " nights.";
  }
  if (nights > first.max_stay) {
    return "Maximum stay for this arrival is " + first.max_stay + " nights.";
  }
  if (!last?.can_check_out) {
    return last?.closed_to_departure
      ? "Closed to departure on this date."
      : "Choose an available departure within the booking window.";
  }
  for (let d = start; d < end; d = addDays(d, 1)) {
    if (!map.get(d)) {
      return "Some dates have not loaded. Navigate to the dates and try again.";
    }
    if (!map.get(d)?.night_available) {
      return human(d) + " is unavailable within this stay.";
    }
  }
  return null;
}
type Props = {
  roomId: string;
  checkIn: string;
  checkOut: string;
  onRangeChange: (a: string, b: string) => void;
  refreshKey: number;
  onRefresh: () => void;
  disabled?: boolean;
};
export function BookingCalendar({
  roomId,
  checkIn,
  checkOut,
  onRangeChange,
  refreshKey,
  onRefresh,
  disabled = false,
}: Props) {
  const [anchor, setAnchor] = useState(""),
    [meta, setMeta] = useState<CalendarResponse | null>(null),
    [days, setDays] = useState<Map<string, CalendarDay>>(new Map()),
    [loading, setLoading] = useState(true),
    [loadError, setLoadError] = useState(""),
    [feedback, setFeedback] = useState(""),
    [hover, setHover] = useState<string | null>(null),
    [dragPreview, setDragPreview] = useState<{
      start: string;
      end: string;
    } | null>(null),
    [retry, setRetry] = useState(0);
  const drag = useRef<{ start: string; end: string; moved: boolean } | null>(
      null,
    ),
    suppressClick = useRef<{ date: string; until: number } | null>(null);
  useEffect(() => setAnchor(month(day(0))), []);
  useEffect(() => {
    if (!anchor || !roomId) {
      return;
    }
    const ctl = new AbortController();
    setLoading(true);
    setLoadError("");
    setHover(null);
    // Include the trailing departure boundary after the second displayed month.
    api<CalendarResponse>(
      "/calendar?" +
        new URLSearchParams({
          room_id: String(roomId),
          start_date: anchor,
          end_date: month(anchor, 2),
        }),
      { signal: ctl.signal },
    )
      .then((data) => {
        if (ctl.signal.aborted) {
          return;
        }
        setMeta(data);
        setDays((old) => {
          const next = new Map(old);
          for (const d of data.days) {
            next.set(d.date, d);
          }
          return next;
        });
      })
      .catch((e) => {
        if (!ctl.signal.aborted) {
          setLoadError(e.message);
        }
      })
      .finally(() => {
        if (!ctl.signal.aborted) {
          setLoading(false);
        }
      });
    return () => ctl.abort();
  }, [anchor, roomId, retry, refreshKey]);
  const min = days.get(checkIn)?.min_stay ?? 1,
    max = days.get(checkIn)?.max_stay ?? 30;
  const months = useMemo(
    () => (anchor ? [anchor, month(anchor, 1)] : []),
    [anchor],
  );
  const preview =
    dragPreview ??
    (!checkOut && checkIn && hover && !reason(days, checkIn, hover)
      ? { start: checkIn, end: hover }
      : null);
  const selectedStart = dragPreview?.start ?? checkIn;
  const selectedEnd = dragPreview?.end ?? (checkOut || preview?.end || "");
  const isPreview = !!dragPreview || (!checkOut && !!preview);
  function commit(start: string, end: string) {
    const issue = reason(days, start, end);
    if (issue) {
      setFeedback(issue);
      setHover(null);
      onRangeChange("", "");
      return;
    }
    setFeedback("");
    setHover(null);
    onRangeChange(start, end);
  }
  function click(ymd: string) {
    if (disabled || loading) {
      return;
    }
    if (
      suppressClick.current?.date === ymd &&
      Date.now() < suppressClick.current.until
    ) {
      suppressClick.current = null;
      return;
    }
    setFeedback("");
    const current = days.get(ymd);
    if (!checkIn || checkOut || ymd < checkIn) {
      if (current?.can_check_in) {
        onRangeChange(ymd, "");
      }
      return;
    }
    if (ymd === checkIn) {
      onRangeChange("", "");
      setHover(null);
      return;
    }
    commit(checkIn, ymd);
  }
  function dayAt(e: React.PointerEvent<HTMLElement>) {
    return (e.target as HTMLElement).closest<HTMLElement>(
      "[data-calendar-date]",
    )?.dataset.calendarDate;
  }
  function pointerDown(e: React.PointerEvent<HTMLDivElement>) {
    if (e.pointerType !== "mouse" || e.button !== 0 || disabled || loading) {
      return;
    }
    const ymd = dayAt(e);
    if (
      ymd &&
      days.get(ymd)?.can_check_in &&
      !((e.target as HTMLElement).closest("button") as HTMLButtonElement | null)
        ?.disabled
    ) {
      drag.current = { start: ymd, end: ymd, moved: false };
      setDragPreview(null);
    }
  }
  function pointerMove(e: React.PointerEvent<HTMLDivElement>) {
    const d = drag.current,
      ymd = dayAt(e);
    if (d && e.buttons === 0) {
      drag.current = null;
      setDragPreview(null);
      return;
    }
    if (!d || !ymd || (d.start === ymd && !d.moved)) {
      return;
    }
    d.end = ymd;
    d.moved = true;
    const [start, end] = [d.start, d.end].sort();
    if (start !== end && !reason(days, start, end)) {
      setDragPreview({ start, end });
    } else {
      setDragPreview(null);
    }
  }
  function pointerUp(e: React.PointerEvent<HTMLDivElement>) {
    const d = drag.current;
    drag.current = null;
    setDragPreview(null);
    if (!d?.moved) {
      return;
    }
    const end = dayAt(e) ?? d.end;
    suppressClick.current = { date: end, until: Date.now() + 500 };
    const [a, b] = [d.start, end].sort();
    if (a !== b) {
      commit(a, b);
    }
  }
  function shift(n: number) {
    setHover(null);
    setFeedback("");
    setAnchor((a) => month(a, n));
  }
  function describe(d: CalendarDay | undefined, ymd: string, los: string) {
    const price =
      d?.price_cents !== null && d?.price_cents !== undefined
        ? ", USD " + d.price_cents / 100 + " per night"
        : "";
    const state =
      d?.state === "available"
        ? d.available_units + " available"
        : d?.state === "past"
          ? "past date"
          : d?.state === "outside"
            ? "outside arrival window"
            : d?.state === "unavailable"
              ? "unavailable"
              : "loading";
    return (
      human(ymd) +
      ", " +
      state +
      price +
      (d && d.can_check_in
        ? ", min " + d.min_stay + ", max " + d.max_stay + " nights"
        : "") +
      (d?.closed_to_arrival ? ", closed to arrival" : "") +
      (d?.closed_to_departure ? ", closed to departure" : "") +
      (los ? ", " + los : "") +
      (ymd === checkIn ? ", check-in" : ymd === checkOut ? ", check-out" : "")
    );
  }
  return (
    <section className="stay-calendar" aria-label="Select booking dates">
      <div className="stay-calendar-top">
        <span className="flex gap-1.5 items-center">
          <CalendarDays size={15} /> Select dates
        </span>
        <span className="domain-note">USD / night · Thailand time</span>
      </div>
      <div className="stay-calendar-toolbar">
        <Button
          variant="ghost"
          size="sm"
          aria-label="Previous month"
          disabled={loading || !anchor || !meta || anchor <= month(meta.today)}
          onClick={() => shift(-1)}
        >
          <ChevronLeft size={18} />
        </Button>
        <span className="text-xs text-[#61736a]">
          {loading ? "Loading availability…" : "Click or drag a date range"}
        </span>
        <Button
          variant="ghost"
          size="sm"
          aria-label="Next month"
          disabled={
            loading ||
            !anchor ||
            !meta ||
            month(anchor, 1) > month(meta.max_check_out)
          }
          onClick={() => shift(1)}
        >
          <ChevronRight size={18} />
        </Button>
      </div>
      {loadError && (
        <div className="calendar-alert" role="alert">
          {loadError}{" "}
          <button onClick={() => setRetry((n) => n + 1)}>Retry</button>
        </div>
      )}
      <div
        className={"stay-calendar-months" + (loading ? " loading" : "")}
        aria-busy={loading}
        onPointerDown={pointerDown}
        onPointerMove={pointerMove}
        onPointerUp={pointerUp}
        onPointerCancel={() => {
          drag.current = null;
          setDragPreview(null);
        }}
        onPointerLeave={() => {
          drag.current = null;
          setDragPreview(null);
          setHover(null);
        }}
        onDragStart={(e) => e.preventDefault()}
      >
        {months.map((m) => (
          <div className="stay-month" key={m}>
            <h3 className="stay-month-title">{title(m)}</h3>
            <div className="stay-weekdays">
              {weekdays.map((w) => (
                <span key={w}>{w.slice(0, 2)}</span>
              ))}
            </div>
            <div className="stay-days" aria-label={title(m)}>
              {cells(m).map((ymd, i) => {
                if (!ymd) {
                  return (
                    <span
                      key={"empty-" + i}
                      className="stay-day empty"
                      aria-hidden="true"
                    />
                  );
                }
                const d = days.get(ymd),
                  pending = !!checkIn && !checkOut,
                  after = pending && ymd > checkIn;
                const tooShort = after && count(checkIn, ymd) < min,
                  tooLong = after && count(checkIn, ymd) > max;
                const validDeparture =
                  after &&
                  !tooShort &&
                  !tooLong &&
                  !!d?.can_check_out &&
                  !reason(days, checkIn, ymd);
                // A sold night can be the departure boundary for earlier available nights; it cannot be occupied.
                const selectable =
                  !!d &&
                  (after
                    ? (d.can_check_in || validDeparture) &&
                      !tooShort &&
                      !tooLong
                    : d.can_check_in || ymd === checkIn);
                const start = ymd === selectedStart,
                  end = !!selectedEnd && ymd === selectedEnd,
                  inside =
                    !!selectedEnd && ymd > selectedStart && ymd < selectedEnd;
                const los = tooShort
                  ? "minimum stay " + min + " nights"
                  : tooLong
                    ? "maximum stay " + max + " nights"
                    : validDeparture && !d?.can_check_in
                      ? "checkout only"
                      : "";
                const cls = [
                  "stay-day",
                  d?.state ?? "unloaded",
                  d?.state === "available" &&
                  d.available_units < d.capacity_units
                    ? "limited"
                    : "",
                  ymd === meta?.today ? "today" : "",
                  tooShort || tooLong ? "los-blocked" : "",
                  validDeparture && !d?.can_check_in ? "departure-only" : "",
                  start ? "range-start" : "",
                  end ? (isPreview ? "range-preview-end" : "range-end") : "",
                  inside ? (isPreview ? "range-preview" : "range-inside") : "",
                ]
                  .filter(Boolean)
                  .join(" ");
                return (
                  <button
                    type="button"
                    key={ymd}
                    data-calendar-date={ymd}
                    className={cls}
                    disabled={disabled || loading || !selectable}
                    aria-label={describe(d, ymd, los)}
                    aria-pressed={start || end || inside}
                    title={describe(d, ymd, los)}
                    onPointerEnter={() => {
                      if (!drag.current && pending && after) {
                        setHover(ymd);
                      }
                    }}
                    onFocus={() => {
                      if (pending && after) {
                        setHover(ymd);
                      }
                    }}
                    onBlur={() => setHover(null)}
                    onClick={() => click(ymd)}
                  >
                    <span className="stay-day-number">
                      {Number(ymd.slice(8))}
                    </span>
                    <span className="stay-day-price">
                      {end && !isPreview
                        ? ""
                        : d?.price_cents == null
                          ? ""
                          : Math.round(d.price_cents / 100).toLocaleString(
                              "en-US",
                            )}
                    </span>
                    {d?.state === "available" &&
                      (d.min_stay > 1 ||
                        d.max_stay < 30 ||
                        d.closed_to_arrival ||
                        d.closed_to_departure) && (
                        <span aria-hidden="true" className="stay-rule-dot" />
                      )}
                  </button>
                );
              })}
            </div>
          </div>
        ))}
      </div>
      <div className="stay-legend">
        <span>
          <i className="legend-swatch available" /> Available
        </span>
        <span>
          <i className="legend-swatch limited" /> Limited
        </span>
        <span>
          <i className="legend-swatch unavailable" /> Unavailable
        </span>
        <span>
          <i className="legend-swatch rules" /> Stay rules
        </span>
        <button
          type="button"
          aria-label="Refresh calendar availability"
          className="text-[#31564a] ml-auto"
          onClick={onRefresh}
        >
          <RefreshCw size={13} />
        </button>
      </div>
      {feedback && (
        <div role="alert" className="calendar-alert">
          {feedback}
        </div>
      )}
      <div className="stay-calendar-summary" aria-live="polite">
        <div>
          {!checkIn ? (
            <span className="text-[#61736a]">Select your check-in date.</span>
          ) : (
            <>
              <strong>{human(checkIn)}</strong> —{" "}
              {checkOut ? (
                <>
                  <strong>{human(checkOut)}</strong>
                  <span className="stay-summary-meta">
                    {count(checkIn, checkOut)}{" "}
                    {count(checkIn, checkOut) === 1 ? "night" : "nights"}
                  </span>
                </>
              ) : (
                <span>Select check-out date</span>
              )}
              <span className="stay-summary-meta">
                Minimum {min} · Maximum {max} nights for this arrival
              </span>
            </>
          )}
        </div>
        {!!checkIn && (
          <Button
            variant="outline"
            size="sm"
            onClick={() => {
              setHover(null);
              setFeedback("");
              onRangeChange("", "");
            }}
          >
            Clear dates
          </Button>
        )}
      </div>
    </section>
  );
}
