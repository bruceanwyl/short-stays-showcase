"use client";
import { useEffect, useState, useCallback } from "react";
import { useRouter } from "next/navigation";
import Link from "next/link";
import {
  activeHold,
  setActiveHold,
  clearActiveHold,
  rememberOrder,
  latestOrder,
  confirmationHref,
} from "@/lib/reservation-session";
import { Check, ChevronRight, ShieldCheck, RefreshCw } from "lucide-react";
import { Choice, NumberStepper } from "@/components/ui/fields";
import { Checkbox } from "@/components/ui/checkbox";
import { RadioGroup, RadioGroupItem } from "@/components/ui/radio-group";
import { Label } from "@/components/ui/label";
import { Button } from "@/components/ui/button";
import { BookingCalendar } from "@/components/booking-calendar";
import { Card } from "@/components/ui/card";
import {
  api,
  ApiError,
  money,
  type Room,
  type Offer,
  type Quote,
  type Reservation,
} from "@/lib/api";

import {
  LiveCutoff,
  TierSentence,
  GraceNote,
  toneClass,
  PolicyDetails,
} from "@/components/cancellation-terms";
export function BookingWidget() {
  const router = useRouter();
  const [guests, setGuests] = useState(2),
    [addons, setAddons] = useState<string[]>([]);
  const [rooms, setRooms] = useState<Room[]>([]),
    [roomId, setRoomId] = useState(""),
    [checkIn, setCheckIn] = useState(""),
    [checkOut, setCheckOut] = useState(""),
    [quote, setQuote] = useState<Quote | null>(null),
    [busy, setBusy] = useState(false),
    [error, setError] = useState(""),
    [selectedOffer, setSelectedOffer] = useState<string | null>(null),
    [quoteLoading, setQuoteLoading] = useState(false),
    [refreshKey, setRefreshKey] = useState(0),
    [initialising, setInitialising] = useState(true),
    [lastOrder, setLastOrder] = useState<string | null>(null);
  useEffect(() => {
    let live = true;
    async function initialise() {
      try {
        const r = await api<Room[]>("/rooms");
        if (!live) {
          return;
        }
        setRooms(r);
        const requested = new URLSearchParams(window.location.search).get(
          "room",
        );
        const choice = r.find((x) => x.id === requested) ?? r[0];
        if (choice) {
          setRoomId(choice.id);
        }
        setGuests(choice?.guest_rules?.included_guests ?? 2);
        const token = activeHold();
        if (token) {
          try {
            const current = await api<Reservation>("/reservation", { token });
            if (!live) {
              return;
            }
            if (current.status === "held") {
              router.replace(window.location.pathname + "/checkout");
              return;
            }
            rememberOrder(current, token);
            clearActiveHold(token);
          } catch (e) {
            if (!live) {
              return;
            }
            if (e instanceof ApiError && [401, 404].includes(e.status)) {
              clearActiveHold(token);
            } else {
              setError(
                (e as Error).message +
                  " Please retry before making another booking.",
              );
              return;
            }
          }
        }
        setLastOrder(latestOrder());
      } catch (e) {
        if (live) {
          setError((e as Error).message);
        }
      } finally {
        if (live) {
          setInitialising(false);
        }
      }
    }
    initialise();
    return () => {
      live = false;
    };
  }, [router]);
  const run = async <T,>(fn: () => Promise<T>) => {
    setBusy(true);
    setError("");
    try {
      return await fn();
    } catch (e) {
      setError((e as Error).message);
    } finally {
      setBusy(false);
    }
  };
  useEffect(() => {
    if (!checkIn || !checkOut || initialising) {
      setQuote(null);
      setQuoteLoading(false);
      return;
    }
    const ctl = new AbortController();
    setQuote(null);
    setQuoteLoading(true);
    setError("");
    api<Quote>(
      "/quote?" +
        new URLSearchParams({
          room_id: String(roomId),
          check_in: checkIn,
          check_out: checkOut,
          guests: String(guests),
        }) +
        addons.map((a) => "&addons[]=" + encodeURIComponent(a)).join(""),
      { signal: ctl.signal },
    )
      .then((q) => {
        if (ctl.signal.aborted) {
          return;
        }
        setQuote(q);
        setSelectedOffer((old) => {
          const prior = q.offers.find((o) => o.id === old);
          const sorted = [...q.offers].sort(
            (a, b) => a.total_cents - b.total_cents,
          );
          return (
            (prior
              ? sorted.find((o) => o.policy_name === prior.policy_name)
              : sorted[0]
            )?.id ?? null
          );
        });
      })
      .catch((e) => {
        if (!ctl.signal.aborted) {
          setError(e.message);
        }
      })
      .finally(() => {
        if (!ctl.signal.aborted) {
          setQuoteLoading(false);
        }
      });
    return () => ctl.abort();
  }, [roomId, checkIn, checkOut, refreshKey, initialising, guests, addons]);
  useEffect(() => {
    const focus = () => {
      setRefreshKey((n) => n + 1);
    };
    window.addEventListener("focus", focus);
    return () => window.removeEventListener("focus", focus);
  }, []);
  const rangeChange = (a: string, b: string) => {
    setCheckIn(a);
    setCheckOut(b);
    setQuote(null);
    setSelectedOffer(null);
    setError("");
  };
  const refresh = useCallback(() => setRefreshKey((n) => n + 1), []);
  const hold = () =>
    run(async () => {
      const offer = quote?.offers.find((o) => o.id === selectedOffer);
      if (activeHold()) {
        router.push(window.location.pathname + "/checkout");
        return;
      }
      if (
        !quote ||
        !offer ||
        quote.room_id !== roomId ||
        quote.check_in !== checkIn ||
        quote.check_out !== checkOut
      ) {
        return;
      }
      try {
        const r = await api<Reservation>("/holds", {
          method: "POST",
          body: {
            room_id: quote.room_id,
            rate_plan_id: offer.id,
            check_in: quote.check_in,
            check_out: quote.check_out,
            revision_id: offer.revision_id,
            total_cents: offer.total_cents,
            guests,
            addons,
          },
        });
        const t = r.guest_token!;
        setActiveHold(t);
        router.push(window.location.pathname + "/checkout");
      } catch (e) {
        setRefreshKey((n) => n + 1);
        throw e;
      }
    });
  const room = rooms.find((r) => r.id === roomId),
    rules = room?.guest_rules;
  const offers = quote?.offers;
  const chosen = offers?.find((o) => o.id === selectedOffer);
  const policyChoices = offers
    ? [
        ...new Map(
          [...offers]
            .sort((a, b) => b.total_cents - a.total_cents)
            .map((o) => [o.policy_name, o]),
        ).values(),
      ]
    : [];
  return (
    <Card className="panel p-5 sm:p-7" id="book">
      {error && (
        <div
          className="mb-4 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-800"
          role="alert"
        >
          {error}
        </div>
      )}
      {initialising ? (
        <p role="status" className="text-sm">
          Loading booking availability…
        </p>
      ) : (
        <>
          <div className="eyebrow text-[#6c7f73]">Book direct</div>
          <h2 className="serif text-3xl mt-2 mb-4">Find your stay.</h2>
          {lastOrder && (
            <Link
              href={confirmationHref(lastOrder)}
              className="text-sm underline underline-offset-4 block mb-4"
            >
              View latest booking
            </Link>
          )}
          <Label className="field-label" htmlFor="room">
            Accommodation
          </Label>
          <Choice
            id="room"
            value={roomId}
            onValueChange={(value) => {
              setRoomId(value);
              window.history.replaceState(
                null,
                "",
                window.location.pathname + "?room=" + value + "#book",
              );
              setGuests(
                rooms.find((r) => r.id === value)?.guest_rules
                  ?.included_guests ?? 2,
              );
              setAddons([]);
              rangeChange("", "");
            }}
          >
            {rooms.map((r) => (
              <option key={r.id} value={r.id}>
                {r.name}
              </option>
            ))}
          </Choice>
          {room && (
            <div className="text-sm text-muted-foreground my-3">
              <p>{room.description}</p>
              {rules && (
                <>
                  <p className="domain-note">
                    Check-in {rules.check_in_time} · Check-out{" "}
                    {rules.check_out_time}
                  </p>
                  {rules.amenities?.length > 0 && (
                    <p className="mt-1">{rules.amenities.join(" · ")}</p>
                  )}
                  {rules.sleeping_spaces?.map((s, i) => (
                    <p key={i} className="domain-note">
                      {s.name}:{" "}
                      {s.beds.map((b) => b.quantity + " " + b.type).join(", ")}
                    </p>
                  ))}
                </>
              )}
            </div>
          )}
          {!!rooms.length && (
            <BookingCalendar
              key={roomId}
              roomId={roomId}
              checkIn={checkIn}
              checkOut={checkOut}
              onRangeChange={rangeChange}
              refreshKey={refreshKey}
              onRefresh={refresh}
              disabled={busy}
            />
          )}
          {rules && (
            <>
              <Label htmlFor="guests" className="field-label mt-4">
                Guests
              </Label>
              <NumberStepper
                id="guests"
                aria-label="Guests"
                min={1}
                max={rules.max_guests ?? 50}
                value={guests}
                onValueChange={(value) => {
                  const v = Number(value);
                  if (
                    Number.isInteger(v) &&
                    v >= 1 &&
                    v <= (rules.max_guests ?? 50)
                  ) {
                    setGuests(v);
                  }
                }}
                className="max-w-48"
              />
              {rules.addons.length > 0 && (
                <div className="mt-4 space-y-2">
                  <div className="font-semibold text-sm">Extras</div>
                  {rules.addons.map((a) => (
                    <Label
                      key={a.id}
                      htmlFor={"extra-" + a.id}
                      className="flex gap-2 text-sm items-start"
                    >
                      <Checkbox
                        id={"extra-" + a.id}
                        className="mt-0.5"
                        disabled={a.mandatory}
                        checked={a.mandatory || addons.includes(a.id)}
                        onCheckedChange={(checked) =>
                          setAddons((old) =>
                            checked === true
                              ? [...old, a.id]
                              : old.filter((x) => x !== a.id),
                          )
                        }
                      />
                      <span>
                        {a.name} ·{" "}
                        {a.type === "percentage"
                          ? a.value / 100 + "%"
                          : money(a.value)}{" "}
                        {a.type.replaceAll("_", " ")}{" "}
                        {a.mandatory ? "(required)" : ""}{" "}
                        {a.pay_at_property ? "· Pay at property" : ""}
                      </span>
                    </Label>
                  ))}
                </div>
              )}
              {room?.location && (
                <div
                  className="mt-3 text-xs text-[#61736a]"
                  data-map-mode={room.location.map_display_mode}
                >
                  {room.location.street_address ?? room.location.redacted_text}{" "}
                  · {room.location.locality}
                  <svg
                    viewBox="0 0 240 76"
                    role="img"
                    aria-label={
                      room.location.is_redacted
                        ? "Approximate fictional area"
                        : "Fictional location pin"
                    }
                    className="w-full my-2 rounded border bg-[#e9eee5]"
                  >
                    <path
                      d="M0 55Q80 6 160 40T240 20M30 0L90 76M200 0L170 76"
                      fill="none"
                      stroke="white"
                      strokeWidth="8"
                    />
                    {room.location.is_redacted ? (
                      <circle
                        cx="120"
                        cy="38"
                        r="24"
                        fill="#31564a33"
                        stroke="#31564a"
                        strokeDasharray="3 3"
                      />
                    ) : (
                      <g>
                        <path
                          d="M120 55C110 40 104 25 120 22C136 25 130 40 120 55Z"
                          fill="#31564a"
                        />
                        <circle cx="120" cy="31" r="4" fill="white" />
                      </g>
                    )}
                    <text x="6" y="69" fontSize="8" fill="#506357">
                      Fictional location illustration
                    </text>
                  </svg>
                </div>
              )}
            </>
          )}
          {quoteLoading && (
            <div role="status" className="text-sm text-[#61736a] py-4">
              Checking the live rate plans and cancellation terms…
            </div>
          )}
          {quote && (
            <div className="mt-4">
              <div className="flex items-center justify-between mb-3">
                <strong className="text-sm">
                  {quote.available
                    ? quote.available + " available"
                    : "Sold out"}
                </strong>
                <span className="domain-note">
                  {quote.nights} {quote.nights === 1 ? "night" : "nights"} ·{" "}
                  {quote.min_stay}–{quote.max_stay} night stay
                </span>
              </div>
              {policyChoices.length > 1 && (
                <div className="text-sm font-semibold mb-2">
                  Choose your rate
                </div>
              )}
              {policyChoices.length > 1 && (
                <RadioGroup
                  aria-label="Choose your rate"
                  value={String(selectedOffer ?? "")}
                  onValueChange={(value) => setSelectedOffer(value)}
                  className="gap-2"
                >
                  {policyChoices.map((o) => (
                    <OfferOption
                      key={o.id}
                      o={o}
                      selected={selectedOffer === o.id}
                    />
                  ))}
                </RadioGroup>
              )}
              {chosen && (
                <div className="mt-4">
                  <div className="border-y border-[#dce2da] py-3 space-y-2 text-sm">
                    <div className="flex justify-between">
                      <span>
                        Accommodation · {quote.nights}{" "}
                        {quote.nights === 1 ? "night" : "nights"}{" "}
                        {quote.pricing_basis === "per_guest"
                          ? "× " + quote.guests + " guests"
                          : "(includes " +
                            quote.included_guests +
                            (quote.included_guests_max !== quote.included_guests
                              ? "–" + quote.included_guests_max
                              : "") +
                            " guests/night)"}
                      </span>
                      <span>{money(chosen.subtotal_cents)}</span>
                    </div>
                    {chosen.extra_guest_cents > 0 && (
                      <div className="flex justify-between">
                        <span>Extra guest fee</span>
                        <span>{money(chosen.extra_guest_cents)}</span>
                      </div>
                    )}
                    {chosen.discount_cents !== 0 && (
                      <div className="flex justify-between text-[#31564a]">
                        <span>
                          {chosen.discount_cents > 0
                            ? "Rate plan saving"
                            : "Rate plan adjustment"}
                        </span>
                        <span>
                          {chosen.discount_cents > 0 ? "−" : "+"}
                          {money(Math.abs(chosen.discount_cents))}
                        </span>
                      </div>
                    )}
                    {chosen.charges.lines.map((l, i) => (
                      <div
                        key={i}
                        className={
                          "flex justify-between " +
                          (l.pay_at_property ? "text-[#61736a]" : "")
                        }
                      >
                        <span>
                          {l.name}
                          {l.pay_at_property ? " · Pay at property" : ""}
                        </span>
                        <span>{money(l.cents)}</span>
                      </div>
                    ))}
                    {chosen.charges.deposit > 0 && (
                      <div className="flex justify-between">
                        <span>Security deposit (refundable)</span>
                        <span>{money(chosen.charges.deposit)}</span>
                      </div>
                    )}
                    <div className="border-t border-[#dce2da] pt-2 flex justify-between font-bold text-lg">
                      <span>
                        {chosen.charges.property || chosen.charges.deposit
                          ? "Amount due now"
                          : "Total stay"}
                      </span>
                      <span>{money(chosen.total_cents)}</span>
                    </div>
                    {!!(chosen.charges.property || chosen.charges.deposit) && (
                      <div className="flex justify-between text-[#61736a]">
                        <span>Total cost of stay</span>
                        <span>{money(chosen.stay_cents)}</span>
                      </div>
                    )}
                    {!!chosen.charges.offline_deposit && (
                      <p className="text-sm text-blue-800 bg-blue-50 rounded p-2">
                        A fully refundable{" "}
                        {money(chosen.charges.offline_deposit)} damage deposit
                        is required at check-in.
                      </p>
                    )}
                  </div>
                  <Card className="bg-muted/60 p-3 mt-3 text-sm space-y-2">
                    <div className="font-semibold">{chosen.policy_name}</div>
                    <TierSentence policy={chosen.cancellation} />
                    <GraceNote policy={chosen.cancellation} />
                    <LiveCutoff
                      policy={chosen.cancellation}
                      onBoundary={refresh}
                    />
                    <PolicyDetails
                      policy={chosen.cancellation}
                      name={chosen.policy_name}
                    />
                  </Card>
                  <Button
                    className="w-full mt-4"
                    disabled={
                      busy || quoteLoading || !quote.available || !selectedOffer
                    }
                    onClick={hold}
                  >
                    Book now <ChevronRight size={17} />
                  </Button>
                </div>
              )}
              <Button
                type="button"
                variant="ghost"
                size="sm"
                className="mt-2 text-xs flex gap-1 items-center mx-auto text-muted-foreground"
                onClick={refresh}
              >
                <RefreshCw size={12} /> Refresh availability and quote
              </Button>
            </div>
          )}
          <p className="domain-note mt-5 flex gap-2 items-start">
            <ShieldCheck size={17} className="shrink-0" /> This fictional hotel
            uses a live booking engine. Only simulated payments are available.
          </p>
        </>
      )}
    </Card>
  );
}
function OfferOption({ o, selected }: { o: Offer; selected: boolean }) {
  const id = "offer-" + o.id;
  return (
    <Card
      className={
        "p-3 " + (selected ? "border-primary bg-secondary/40" : "bg-card")
      }
    >
      <Label htmlFor={id} className="flex gap-2 cursor-pointer items-center">
        <RadioGroupItem id={id} value={String(o.id)} />
        <span className="text-sm font-medium grow">{o.name}</span>
        <strong>{money(o.total_cents)}</strong>
      </Label>
      <div
        className={
          "text-xs pl-6 mt-1 " + toneClass(o.cancellation.display_tier.tone)
        }
      >
        {o.policy_name} · {o.cancellation.display_tier.refund_bps / 100}% refund
        tier
      </div>
    </Card>
  );
}
