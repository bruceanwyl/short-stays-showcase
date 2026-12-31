"use client";
import { useEffect, useState } from "react";
import { api, day, money, type Overview, type Reservation } from "@/lib/api";
import { Card } from "@/components/ui/card";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Badge } from "@/components/ui/badge";
import {
  Dialog,
  DialogContent,
  DialogTitle,
  DialogDescription,
  DialogTrigger,
} from "@/components/ui/dialog";
import { PolicyTimeline } from "@/components/cancellation-terms";
export function ReservationDetails({ r }: { r: Reservation }) {
  return (
    <Dialog>
      <DialogTrigger asChild>
        <Button size="sm" variant="outline">
          Details
        </Button>
      </DialogTrigger>
      <DialogContent className="sm:max-w-2xl max-h-[90vh] overflow-y-auto">
        <DialogTitle>Reservation {r.reference}</DialogTitle>
        <DialogDescription>
          {r.room} · {r.rate_plan} · {r.status}
        </DialogDescription>
        <dl className="grid grid-cols-2 gap-3 text-sm">
          <dt>Arrival</dt>
          <dd>{r.check_in}</dd>
          <dt>Departure</dt>
          <dd>{r.check_out}</dd>
          <dt>Guests</dt>
          <dd>{r.guests}</dd>
          <dt>Amount due at booking</dt>
          <dd>{money(r.total_cents)}</dd>
          <dt>Stay cost</dt>
          <dd>{money(r.stay_cents)}</dd>
          <dt>Cancellation contract</dt>
          <dd>
            {r.policy} · revision #{r.policy_revision_id}
          </dd>
          <dt>Refund</dt>
          <dd>
            {r.refund_cents == null
              ? money(r.preview_refund_cents) + " if cancelled now"
              : money(r.refund_cents)}
          </dd>
        </dl>
        <PolicyTimeline policy={r.cancellation} />
      </DialogContent>
    </Dialog>
  );
}
function add(from: string, n: number) {
  const d = new Date(from + "T12:00:00Z");
  d.setUTCDate(d.getUTCDate() + n);
  return d.toISOString().slice(0, 10);
}
type InventoryStatus =
  | "available"
  | "held"
  | "confirmed"
  | "shared"
  | "maintenance"
  | "shared_maintenance"
  | "historical";
type InventoryCell = {
  date: string;
  status: InventoryStatus;
  reservation_reference: string | null;
  reservation_id: string | null;
  reason: string | null;
  pool_available_tokens: number;
};
type InventoryRow = {
  id: string;
  room_type_id: string;
  label: string;
  name: string;
  slot: number;
  tokens_required: number;
  published: boolean;
  historical: boolean;
  days: InventoryCell[];
};
type InventoryGroup = {
  id: string;
  name: string;
  capacity: number;
  days: {
    night: string;
    available: number;
    capacity: number;
    held: number;
    confirmed: number;
    blocked: number;
  }[];
  rows: InventoryRow[];
};
type InventoryScheduleResponse = {
  start_date: string;
  end_date: string;
  pools: InventoryGroup[];
  reservations: Reservation[];
};
const appearance: Record<InventoryStatus, { label: string; style: string }> = {
  available: { label: "Available", style: "inventory-available" },
  confirmed: { label: "Booked", style: "inventory-confirmed" },
  held: { label: "Held", style: "inventory-held" },
  shared: { label: "Shared", style: "inventory-shared" },
  maintenance: { label: "Closure", style: "inventory-maintenance" },
  shared_maintenance: { label: "Blocked", style: "inventory-mixed" },
  historical: { label: "Retired", style: "bg-muted text-muted-foreground" },
};
export function ReservationSchedule({
  overview,
  token,
}: {
  overview: Overview;
  token: string;
}) {
  const [from, setFrom] = useState(day(0)),
    [schedule, setSchedule] = useState<InventoryScheduleResponse | null>(null),
    [err, setErr] = useState(""),
    [loading, setLoading] = useState(true);
  const dates = Array.from({ length: 14 }, (_, i) => add(from, i));
  useEffect(() => {
    let active = true,
      pending = false;
    setLoading(true);
    setSchedule(null);
    const refresh = () => {
      if (pending) {
        return;
      }
      pending = true;
      api<InventoryScheduleResponse>(
        "/admin/reservations/inventory-schedule?" +
          new URLSearchParams({ start_date: from, end_date: add(from, 14) }),
        { token },
      )
        .then((r) => {
          if (active) {
            setSchedule(r);
            setErr("");
          }
        })
        .catch((e) => {
          if (active) {
            setErr(e.message);
          }
        })
        .finally(() => {
          pending = false;
          if (active) {
            setLoading(false);
          }
        });
    };
    refresh();
    const interval = setInterval(() => {
      if (document.visibilityState === "visible") {
        refresh();
      }
    }, 15000);
    window.addEventListener("focus", refresh);
    return () => {
      active = false;
      clearInterval(interval);
      window.removeEventListener("focus", refresh);
    };
  }, [from, token, overview]);
  return (
    <Card className="space-y-4">
      <div className="flex justify-between flex-wrap gap-2">
        <div>
          <h3 className="section-title">Reservation calendar</h3>
          <p className="domain-note">
            Each row is a sellable inventory slot. Shared pool restrictions are
            not direct reservations.
          </p>
        </div>
        <div className="flex gap-2">
          <Button
            aria-label="Previous fortnight"
            variant="outline"
            onClick={() => setFrom(add(from, -14))}
          >
            ←
          </Button>
          <Input
            aria-label="Schedule start date"
            type="date"
            value={from}
            onChange={(e) => {
              if (e.target.value) {
                setFrom(e.target.value);
              }
            }}
          />
          <Button
            aria-label="Next fortnight"
            variant="outline"
            onClick={() => setFrom(add(from, 14))}
          >
            →
          </Button>
        </div>
      </div>
      <div
        className="flex flex-wrap gap-2 text-xs"
        aria-label="Calendar legend"
      >
        {(
          [
            "available",
            "confirmed",
            "held",
            "shared",
            "maintenance",
            "shared_maintenance",
          ] as InventoryStatus[]
        ).map((k) => (
          <span
            className={
              "px-2 py-1 rounded border border-transparent " +
              appearance[k].style
            }
            key={k}
          >
            {k === "shared"
              ? "Unavailable · shared pool"
              : k === "shared_maintenance"
                ? "Shared + closure"
                : appearance[k].label}
          </span>
        ))}
      </div>
      {err && (
        <p role="alert" className="status-error-text">
          {err}
        </p>
      )}
      {loading && (
        <p role="status" className="domain-note">
          Loading physical inventory…
        </p>
      )}
      {schedule && (
        <>
          <div className="overflow-x-auto">
            <div className="min-w-[1150px]">
              <div className="grid grid-cols-[190px_repeat(14,minmax(0,1fr))] gap-1 text-xs text-muted-foreground mb-2">
                <span>Inventory offering</span>
                {dates.map((d) => (
                  <span key={d} className="text-center">
                    {d.slice(5)}
                  </span>
                ))}
              </div>
              {schedule.pools.map((pool) => (
                <section key={pool.id} className="border rounded-lg p-2 mb-3">
                  <div className="grid grid-cols-[182px_repeat(14,minmax(0,1fr))] gap-1 items-center text-xs mb-2">
                    <div className="font-semibold">
                      {pool.name}
                      <div className="domain-note">
                        {pool.capacity} shared tokens
                      </div>
                    </div>
                    {pool.days.map((d) => (
                      <div
                        key={d.night}
                        className="text-center text-muted-foreground"
                        title={
                          d.available +
                          " of " +
                          d.capacity +
                          " pool tokens available"
                        }
                      >
                        {d.available}/{d.capacity}
                      </div>
                    ))}
                  </div>
                  {pool.rows.map((row) => (
                    <div
                      key={row.id}
                      className="grid grid-cols-[182px_repeat(14,minmax(0,1fr))] gap-1 text-xs mb-1 items-stretch"
                      data-inventory-row={row.id}
                    >
                      <div className="font-medium p-2 leading-tight">
                        {row.label}
                        <div className="domain-note">
                          {row.tokens_required} token
                          {row.tokens_required === 1 ? "" : "s"}
                          {!row.published ? " · Draft" : ""}
                          {row.historical ? " · Historic" : ""}
                        </div>
                      </div>
                      {row.days.map((cell) => {
                        const view = appearance[cell.status];
                        const desc =
                          cell.date +
                          " · " +
                          row.label +
                          " · " +
                          (cell.status === "shared"
                            ? "Unavailable due to shared inventory"
                            : view.label) +
                          (cell.reservation_reference
                            ? " · " + cell.reservation_reference
                            : "") +
                          (cell.reason ? " · " + cell.reason : "");
                        return (
                          <div
                            key={cell.date}
                            data-inventory-date={cell.date}
                            data-status={cell.status}
                            className={
                              "min-h-10 rounded border border-transparent px-1 flex flex-col items-center justify-center text-center " +
                              view.style
                            }
                            title={desc}
                            aria-label={desc}
                          >
                            <strong className="font-medium text-[10px]">
                              {cell.status === "available" ? "—" : view.label}
                            </strong>
                            {cell.reservation_reference && (
                              <span className="text-[9px] font-mono">
                                {cell.reservation_reference.slice(-4)}
                              </span>
                            )}
                          </div>
                        );
                      })}
                    </div>
                  ))}
                </section>
              ))}
            </div>
          </div>
          <p className="domain-note">
            Booked and held cells identify a reservation for that specific
            offering. Shared cells indicate insufficient tokens because another
            offering uses the same pool. Closures consume capacity but are not
            reservations. Checkout is exclusive. Slot numbers are capacity
            projections, not permanent physical-room assignments.
          </p>
          {schedule.reservations.map((r) => (
            <div
              key={r.id}
              className="flex flex-wrap items-center justify-between gap-2 border-t pt-2 text-sm"
            >
              <span>
                {r.reference} · {r.room} · {r.check_in} → {r.check_out}
              </span>
              <Badge variant="outline">{r.status}</Badge>
              <ReservationDetails r={r} />
            </div>
          ))}
          {!schedule.reservations.length && (
            <p className="domain-note">
              No live reservations in this fortnight.
            </p>
          )}
        </>
      )}
    </Card>
  );
}
