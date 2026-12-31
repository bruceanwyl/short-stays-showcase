"use client";
import { useEffect, useState, useCallback } from "react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import {
  CheckCircle2,
  Clock3,
  ChevronRight,
  ArrowLeft,
  MapPin,
  CalendarDays,
  Users,
  RefreshCw,
} from "lucide-react";
import { api, ApiError, money, type Reservation } from "@/lib/api";
import {
  activeHold,
  clearActiveHold,
  rememberOrder,
  latestOrder,
  receiptToken,
  confirmationHref,
  productHref,
} from "@/lib/reservation-session";
import { Card } from "@/components/ui/card";
import { Button } from "@/components/ui/button";
import { Badge } from "@/components/ui/badge";
import { CancelConfirmation, PolicyDetails } from "@/components/cancellation-terms";

function ReservationSummary({
  r,
  confirmed = false,
}: {
  r: Reservation;
  confirmed?: boolean;
}) {
  return (
    <Card className="space-y-4 p-5 sm:p-6">
      <div className="flex flex-wrap justify-between items-start gap-3">
        <div>
          <p className="eyebrow">Booking reference</p>
          <h2 className="font-mono font-semibold text-xl">{r.reference}</h2>
        </div>
        <Badge variant="outline" className={"pill " + r.status}>
          {r.status}
        </Badge>
      </div>
      <div className="border-t pt-4">
        <h3 className="serif text-3xl">{r.room}</h3>
        <p className="text-sm text-muted-foreground mt-1">{r.rate_plan}</p>
      </div>
      <div className="grid grid-cols-2 sm:grid-cols-3 gap-4 text-sm">
        <div>
          <span className="field-label flex items-center gap-1">
            <CalendarDays size={14} /> Check-in
          </span>
          <strong>{r.check_in}</strong>
        </div>
        <div>
          <span className="field-label flex items-center gap-1">
            <CalendarDays size={14} /> Check-out
          </span>
          <strong>{r.check_out}</strong>
        </div>
        <div>
          <span className="field-label flex items-center gap-1">
            <Users size={14} /> Guests
          </span>
          <strong>{r.guests}</strong>
        </div>
      </div>
      {confirmed && r.confirmed_address && (
        <div className="flex items-start gap-2 text-sm rounded-lg bg-muted p-3">
          <MapPin size={17} className="shrink-0" />
          <span>{r.confirmed_address}</span>
        </div>
      )}
      <div className="border-t pt-3 space-y-2 text-sm">
        <div className="flex justify-between gap-3">
          <span>Accommodation (after rate adjustment)</span>
          <span>
            {money(
              r.stay_cents -
                (r.charges?.lines.reduce((sum, line) => sum + line.cents, 0) ??
                  0),
            )}
          </span>
        </div>
        {r.charges?.lines.map((l, i) => (
          <div key={i} className="flex justify-between gap-3">
            <span>
              {l.name}
              {l.pay_at_property ? " · Pay at property" : ""}
            </span>
            <span>{money(l.cents)}</span>
          </div>
        ))}
        {r.charges?.property ? (
          <div className="flex justify-between gap-3">
            <span>Pay at property</span>
            <span>{money(r.charges.property)}</span>
          </div>
        ) : null}
        {r.charges?.offline_deposit ? (
          <div className="flex justify-between gap-3">
            <span>Offline refundable deposit</span>
            <span>{money(r.charges.offline_deposit)}</span>
          </div>
        ) : null}
        {r.charges?.deposit ? (
          <div className="flex justify-between gap-3">
            <span>Refundable deposit</span>
            <span>{money(r.charges.deposit)}</span>
          </div>
        ) : null}
        <div className="flex justify-between gap-3 border-t pt-3 text-lg font-semibold">
          <span>
            {confirmed ? "Confirmed booking total" : "Amount due now"}
          </span>
          <span>{money(r.total_cents)}</span>
        </div>
        {r.charges?.property || r.charges?.deposit ? (
          <div className="flex justify-between gap-3 text-muted-foreground">
            <span>Total cost of stay</span>
            <span>{money(r.stay_cents)}</span>
          </div>
        ) : null}
        <p className="domain-note">USD · simulated payment only</p>
      </div>
    </Card>
  );
}
function EmptyState({
  message,
  last,
}: {
  message: string;
  last?: string | null;
}) {
  return (
    <Card className="space-y-4 p-6">
      <p role="status">{message}</p>
      <Button asChild>
        <Link href={productHref()}>
          <ArrowLeft size={16} /> Return to product
        </Link>
      </Button>
      {last && (
        <Link href={confirmationHref(last)} className="text-sm underline">
          View latest booking
        </Link>
      )}
    </Card>
  );
}
export function CheckoutFlow() {
  const router = useRouter();
  const [r, setR] = useState<Reservation | null>(null),
    [token, setToken] = useState<string | null>(null),
    [last, setLast] = useState<string | null>(null),
    [loading, setLoading] = useState(true),
    [busy, setBusy] = useState(false),
    [error, setError] = useState(""),
    [seconds, setSeconds] = useState(0);
  const resolve = useCallback(
    async (t: string) => {
      const current = await api<Reservation>("/reservation", { token: t });
      if (current.status === "confirmed" || current.confirmed_at) {
        rememberOrder(current, t);
        router.replace(confirmationHref(current.reference));
        return;
      }
      setR(current);
    },
    [router],
  );
  useEffect(() => {
    const t = activeHold();
    setLast(latestOrder());
    if (!t) {
      setLoading(false);
      return;
    }
    setToken(t);
    resolve(t)
      .catch((e) => {
        if (e instanceof ApiError && [401, 404].includes(e.status)) {
          clearActiveHold(t);
          setToken(null);
        } else {
          setError(e.message);
        }
      })
      .finally(() => setLoading(false));
  }, [resolve]);
  useEffect(() => {
    if (!r || r.status !== "held" || !token) {
      return;
    }
    const finish = Date.parse(r.expires_at),
      offset = Date.parse(r.server_now) - Date.now();
    let requested = false;
    const tick = () => {
      const remaining = Math.max(
        0,
        Math.ceil((finish - Date.now() - offset) / 1000),
      );
      setSeconds(remaining);
      if (!remaining && !requested) {
        requested = true;
        resolve(token).catch((e) => {
          setError(e.message);
          requested = false;
        });
      }
    };
    tick();
    const interval = setInterval(tick, 250);
    return () => clearInterval(interval);
  }, [r, token, resolve]);
  async function confirm() {
    if (!token || busy) {
      return;
    }
    setBusy(true);
    setError("");
    try {
      const current = await api<Reservation>("/reservation/confirm", {
        method: "POST",
        token,
      });
      if (current.status !== "confirmed") {
        throw new Error("The booking could not be confirmed.");
      }
      rememberOrder(current, token);
      router.replace(confirmationHref(current.reference));
    } catch (e) {
      setError((e as Error).message);
      await resolve(token).catch(() => {});
    } finally {
      setBusy(false);
    }
  }
  async function edit() {
    if (!r || !token) {
      return;
    }
    setBusy(true);
    setError("");
    try {
      const current =
        r.status === "held"
          ? await api<Reservation>("/reservation/cancel", {
              method: "POST",
              token,
            })
          : r;
      if (current.confirmed_at) {
        rememberOrder(current, token);
        router.replace(confirmationHref(current.reference));
        return;
      }
      clearActiveHold(token);
      router.replace(productHref(r.room_type_id));
    } catch (e) {
      setError((e as Error).message);
    } finally {
      setBusy(false);
    }
  }
  if (loading) {
    return (
      <Card>
        <p role="status">Loading your reservation hold…</p>
      </Card>
    );
  }
  if (!r) {
    return (
      <div className="space-y-3">
        {error && (
          <Card role="alert" className="text-red-800">
            {error}
            {token && (
              <Button
                variant="outline"
                onClick={() => {
                  setLoading(true);
                  resolve(token)
                    .catch((e) => setError(e.message))
                    .finally(() => setLoading(false));
                }}
              >
                Retry
              </Button>
            )}
          </Card>
        )}
        <EmptyState
          message={
            token
              ? "Unable to load this hold."
              : "You have no active reservation hold."
          }
          last={last}
        />
      </div>
    );
  }
  return (
    <div className="space-y-4">
      {error && (
        <p role="alert" className="text-red-800">
          {error}
        </p>
      )}
      <ReservationSummary r={r} />
      {r.status === "held" ? (
        <Card className="space-y-4 p-5">
          <div className="bg-[#f8eed4] border border-[#e4d3a3] rounded-lg p-4">
            <div className="flex items-center justify-between gap-2">
              <strong className="flex items-center gap-2">
                <Clock3 size={17} /> Room held for you
              </strong>
              <span className="font-mono text-xl font-semibold" role="timer">
                {Math.floor(seconds / 60)}:
                {String(seconds % 60).padStart(2, "0")}
              </span>
            </div>
            <p className="text-xs mt-2">
              The server releases this inventory when the countdown ends.
            </p>
          </div>
          <div>
            <h3 className="font-semibold">Simulated payment</h3>
            <p className="text-sm text-muted-foreground">
              No card details, real charge or gateway. Confirm to make the held
              room a booking.
            </p>
          </div>
          <Button
            className="w-full"
            disabled={busy || seconds === 0}
            onClick={confirm}
          >
            Confirm simulated payment <ChevronRight size={17} />
          </Button>
          <Button
            variant="ghost"
            className="w-full"
            disabled={busy}
            onClick={edit}
          >
            Edit your booking (release hold)
          </Button>
        </Card>
      ) : (
        <Card className="space-y-3">
          <p>
            {r.status === "expired"
              ? "Your hold expired and inventory has been released."
              : "This hold has been released."}
          </p>
          <Button disabled={busy} onClick={edit}>
            <ArrowLeft size={16} /> Return to product
          </Button>
        </Card>
      )}
    </div>
  );
}
export function OrderConfirmation() {
  const [r, setR] = useState<Reservation | null>(null),
    [token, setToken] = useState<string | null>(null),
    [loading, setLoading] = useState(true),
    [error, setError] = useState(""),
    [busy, setBusy] = useState(false);
  const refresh = useCallback(async (t: string, reference: string) => {
    const current = await api<Reservation>("/reservation", { token: t });
    if (current.reference !== reference || !current.confirmed_at) {
      throw new Error("This is not a confirmed order.");
    }
    setR(current);
  }, []);
  useEffect(() => {
    const reference =
      new URLSearchParams(window.location.search).get("ref") ?? latestOrder();
    const t = reference ? receiptToken(reference) : null;
    if (!reference || !t) {
      setLoading(false);
      return;
    }
    setToken(t);
    refresh(t, reference)
      .catch((e) => setError(e.message))
      .finally(() => setLoading(false));
  }, [refresh]);
  useEffect(() => {
    if (!token || !r) {
      return;
    }
    const onFocus = () =>
      refresh(token, r.reference).catch((e) => setError(e.message));
    window.addEventListener("focus", onFocus);
    return () => window.removeEventListener("focus", onFocus);
  }, [token, r, refresh]);
  async function cancel() {
    if (!token || busy) {
      return;
    }
    setBusy(true);
    setError("");
    try {
      const current = await api<Reservation>("/reservation/cancel", {
        method: "POST",
        token,
      });
      rememberOrder(current, token);
      setR(current);
    } catch (e) {
      setError((e as Error).message);
    } finally {
      setBusy(false);
    }
  }
  if (loading) {
    return (
      <Card>
        <p role="status">Loading your booking confirmation…</p>
      </Card>
    );
  }
  if (!r) {
    return (
      <div className="space-y-3">
        {error && (
          <p role="alert" className="text-red-800">
            {error}
          </p>
        )}
        <EmptyState message="No booking confirmation is available in this browser session." />
      </div>
    );
  }
  return (
    <div className="space-y-4">
      {error && (
        <p role="alert" className="text-red-800">
          {error}
        </p>
      )}
      {r.status === "confirmed" ? (
        <div className="rounded-xl border border-emerald-200 bg-[#eaf4e9] text-[#24643b] p-5 flex gap-3 items-start">
          <CheckCircle2 size={28} className="shrink-0" />
          <div>
            <h2 className="text-xl font-semibold">Booking confirmed</h2>
            <p className="text-sm mt-1">
              Your reservation is complete. No money has been charged.
            </p>
          </div>
        </div>
      ) : (
        <div className="rounded-xl bg-muted p-5">
          <h2 className="text-xl font-semibold">Booking cancelled</h2>
          <p>
            Inventory released. Simulated refund:{" "}
            <strong>{money(r.refund_cents ?? 0)}</strong>.
          </p>
        </div>
      )}
      <ReservationSummary r={r} confirmed />
      {r.status === "confirmed" && (
        <Card className="space-y-3 p-5">
          <h3 className="font-semibold">Cancellation terms</h3>
          <PolicyDetails
            policy={r.cancellation}
            name={r.policy}
            label="View cancellation policy"
          />
          <div className="flex justify-between items-center gap-2 text-sm">
            <span>
              Refund if cancelled now:{" "}
              <strong>{money(r.preview_refund_cents)}</strong>
            </span>
            <Button
              size="icon"
              variant="ghost"
              aria-label="Refresh cancellation refund"
              onClick={() =>
                token &&
                refresh(token, r.reference).catch((e) => setError(e.message))
              }
            >
              <RefreshCw size={16} />
            </Button>
          </div>
          <CancelConfirmation
            label="Cancel reservation"
            disabled={busy}
            onConfirm={cancel}
          />
        </Card>
      )}
      <div className="grid sm:grid-cols-2 gap-3">
        <Button asChild className="w-full">
          <Link href={productHref(r.room_type_id)}>
            Book again <ChevronRight size={17} />
          </Link>
        </Button>
        <Button asChild variant="outline" className="w-full">
          <Link href={productHref(r.room_type_id)}>
            <ArrowLeft size={16} /> Return to product
          </Link>
        </Button>
      </div>
      <p className="domain-note">
        You can return to this confirmation using View latest booking on the
        product page. Booking again does not cancel your existing reservation.
      </p>
    </div>
  );
}
