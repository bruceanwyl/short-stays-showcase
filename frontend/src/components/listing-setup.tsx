"use client";
import { useState } from "react";
import {
  Plus,
  Check,
  ChevronRight,
  Building2,
  CalendarDays,
  Coins,
  ClipboardCheck,
} from "lucide-react";
import { Card } from "@/components/ui/card";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Choice, NumberStepper } from "@/components/ui/fields";
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogTitle,
} from "@/components/ui/dialog";
import { Field, Dollars } from "@/components/merchant-pricing";
import {
  api,
  day,
  money,
  type Overview,
  type Room,
  type PricingConfig,
  type Policy,
} from "@/lib/api";
type Action = (path: string, body: unknown, method?: string) => Promise<void>;
const stages = [
  ["Identity", Building2],
  ["Inventory", CalendarDays],
  ["Commercial terms", Coins],
  ["Review", ClipboardCheck],
] as const;
export function ListingWizard({
  overview,
  token,
  onCreated,
}: {
  overview: Overview;
  token: string;
  onCreated: (id: string) => Promise<void>;
}) {
  const [open, setOpen] = useState(false),
    [step, setStep] = useState(0),
    [busy, setBusy] = useState(false),
    [error, setError] = useState("");
  const defaults = () => ({
    name: "",
    description: "",
    resource_pool_id: null as string | null,
    capacity: 1,
    tokens_required: 1,
    base_nightly_cents: 16000,
    cancellation_policy_id: overview.policies[0]?.id ?? "",
    basis: "per_room" as "per_room" | "per_guest",
    min_stay: 1,
    max_stay: 30,
    copy_from: null as string | null,
  });
  const [v, setV] = useState(defaults),
    [included, setIncluded] = useState(2),
    [maxGuests, setMaxGuests] = useState<number | null>(4),
    [extra, setExtra] = useState(0),
    [start, setStart] = useState(day(0)),
    [advance, setAdvance] = useState(365),
    [until, setUntil] = useState(""),
    [checkin, setCheckin] = useState("14:00"),
    [cutoff, setCutoff] = useState("19:00");
  const patch = (p: Partial<typeof v>) => setV((old) => ({ ...old, ...p }));
  const pool = overview.pools.find((p) => p.id === v.resource_pool_id);
  const valid =
    step === 0
      ? !!v.name.trim() && !!v.description.trim()
      : step === 1
        ? v.tokens_required >= 1 &&
          v.tokens_required <= (pool?.capacity ?? v.capacity)
        : step === 2
          ? !!start &&
            v.base_nightly_cents >= 100 &&
            v.max_stay >= v.min_stay &&
            (maxGuests === null || included <= maxGuests) &&
            !!checkin &&
            !!cutoff &&
            (!until || until >= start)
          : true;
  function reset() {
    setV(defaults());
    setStep(0);
    setError("");
    setIncluded(2);
    setMaxGuests(4);
    setExtra(0);
    setStart(day(0));
    setAdvance(365);
    setUntil("");
    setCheckin("14:00");
    setCutoff("19:00");
    setOpen(true);
  }
  function copy(id: string | null) {
    const source = overview.rooms.find((r) => r.id === id);
    if (!source) {
      setV(defaults());
      return;
    }
    const c = source.pricing_config;
    setV({
      ...defaults(),
      copy_from: id,
      name: source.name + " copy",
      description: source.description,
      base_nightly_cents: source.base_nightly_cents,
      cancellation_policy_id: source.cancellation_policy_id,
      basis: c.basis,
      min_stay: source.min_stay,
      max_stay: source.max_stay,
    });
    setIncluded(c.included_guests);
    setMaxGuests(c.max_guests);
    setExtra(c.extra_guest_cents);
    setAdvance(c.max_advance_booking_days);
    setUntil(c.bookable_until_date ?? "");
    setCheckin(c.check_in_time);
    setCutoff(c.cutoff);
  }
  async function create() {
    setBusy(true);
    setError("");
    try {
      const source = overview.rooms.find(
        (r) => r.id === v.copy_from,
      )?.pricing_config;
      const config: Partial<PricingConfig> = {
        ...source,
        basis: v.basis,
        included_guests: included,
        max_guests: maxGuests,
        extra_guest_cents: extra,
        check_in_time: checkin,
        cutoff,
        max_advance_booking_days: advance,
        bookable_until_date: until || null,
        base_rates: [
          {
            start_date: start,
            nightly_cents: v.base_nightly_cents,
            extra_guest_cents: extra,
            included_guests: included,
            min_stay: v.min_stay,
            max_stay: v.max_stay,
          },
        ],
        overrides: [],
      };
      const result = await api<{ id: string }>("/admin/rooms", {
        method: "POST",
        token,
        body: { ...v, pricing_config: config },
      });
      setOpen(false);
      await onCreated(result.id);
    } catch (e) {
      setError((e as Error).message);
    } finally {
      setBusy(false);
    }
  }
  return (
    <>
      <Button onClick={reset}>
        <Plus size={17} /> New accommodation
      </Button>
      <Dialog
        open={open}
        onOpenChange={(value) => {
          if (!busy) {
            setOpen(value);
          }
        }}
      >
        <DialogContent className="sm:max-w-3xl max-h-[92vh] overflow-y-auto">
          <DialogTitle className="serif text-3xl">
            Create accommodation
          </DialogTitle>
          <DialogDescription>
            Set up a sellable offering in four steps. Nothing goes live until
            you publish it.
          </DialogDescription>
          <div className="grid grid-cols-4 gap-2" aria-label="Setup progress">
            {stages.map(([label, Icon], i) => (
              <button
                key={label}
                type="button"
                disabled={i > step || busy}
                onClick={() => setStep(i)}
                className={
                  "flex flex-col gap-1 items-start rounded-lg text-left border p-2 text-xs " +
                  (i === step ? "border-primary bg-secondary" : "")
                }
              >
                <span className="flex items-center gap-1">
                  {i < step ? <Check size={15} /> : <Icon size={15} />} {i + 1}
                </span>
                <strong>{label}</strong>
              </button>
            ))}
          </div>
          {step === 0 && (
            <div className="space-y-3">
              <Field name="Start from existing accommodation (optional)">
                <Choice
                  value={v.copy_from ?? ""}
                  onValueChange={(n) => copy(n || null)}
                >
                  <option value="">Start from scratch</option>
                  {overview.rooms.map((r) => (
                    <option key={r.id} value={r.id}>
                      {r.name}
                    </option>
                  ))}
                </Choice>
              </Field>
              <p className="domain-note">
                Copying carries over commercial rules and rate plans, but starts
                a fresh effective base rate. Reservations, closures and manual
                overrides are not copied. Choose a fresh inventory pool or
                explicitly share one.
              </p>
              <Field name="Accommodation name">
                <Input
                  value={v.name}
                  onChange={(e) => patch({ name: e.target.value })}
                  maxLength={100}
                />
              </Field>
              <Field name="Guest-facing description">
                <Input
                  value={v.description}
                  onChange={(e) => patch({ description: e.target.value })}
                  maxLength={500}
                />
              </Field>
            </div>
          )}
          {step === 1 && (
            <div className="space-y-3">
              <Field name="Resource pool">
                <Choice
                  value={v.resource_pool_id ?? ""}
                  onValueChange={(n) => patch({ resource_pool_id: n || null })}
                >
                  <option value="">Create a dedicated pool</option>
                  {overview.pools.map((p) => (
                    <option key={p.id} value={p.id}>
                      {p.name} · {p.capacity} tokens
                    </option>
                  ))}
                </Choice>
              </Field>
              <div className="grid sm:grid-cols-2 gap-4">
                {!pool && (
                  <Field name="Physical capacity">
                    <NumberStepper
                      min={1}
                      max={50}
                      value={v.capacity}
                      onValueChange={(n) => patch({ capacity: +n })}
                    />
                  </Field>
                )}
                <Field name="Tokens consumed per booking">
                  <NumberStepper
                    min={1}
                    max={pool?.capacity ?? v.capacity}
                    value={v.tokens_required}
                    onValueChange={(n) => patch({ tokens_required: +n })}
                  />
                </Field>
              </div>
              <div className="rounded-lg bg-secondary p-4">
                <strong>
                  {Math.floor(
                    (pool?.capacity ?? v.capacity) /
                      Math.max(1, v.tokens_required),
                  )}{" "}
                  offering(s) available when the pool is empty
                </strong>
                <p className="domain-note">
                  Shared pool bookings reduce availability across all offerings
                  using that pool.
                </p>
              </div>
            </div>
          )}
          {step === 2 && (
            <div className="grid sm:grid-cols-2 gap-3">
              <Field name="Price basis">
                <Choice
                  value={v.basis}
                  onValueChange={(n) => patch({ basis: n as typeof v.basis })}
                >
                  <option value="per_room">Per room / night</option>
                  <option value="per_guest">Per guest / night</option>
                </Choice>
              </Field>
              <Field name="Initial nightly USD">
                <Dollars
                  value={v.base_nightly_cents}
                  onChange={(n) => patch({ base_nightly_cents: n })}
                />
              </Field>
              <Field name="Effective from">
                <Input
                  type="date"
                  value={start}
                  onChange={(e) => setStart(e.target.value)}
                />
              </Field>
              <Field name="Included guests">
                <NumberStepper
                  min={1}
                  max={50}
                  value={included}
                  onValueChange={(n) => setIncluded(+n)}
                />
              </Field>
              <Field name="Maximum guests (blank = unlimited)">
                <NumberStepper
                  min={1}
                  max={50}
                  value={maxGuests ?? ""}
                  onValueChange={(n) => setMaxGuests(n ? +n : null)}
                />
              </Field>
              {v.basis === "per_room" && (
                <Field name="Extra guest per night USD">
                  <Dollars value={extra} onChange={setExtra} />
                </Field>
              )}
              <Field name="Minimum nights">
                <NumberStepper
                  min={1}
                  max={30}
                  value={v.min_stay}
                  onValueChange={(n) => patch({ min_stay: +n })}
                />
              </Field>
              <Field name="Maximum nights">
                <NumberStepper
                  min={1}
                  max={30}
                  value={v.max_stay}
                  onValueChange={(n) => patch({ max_stay: +n })}
                />
              </Field>
              <Field name="Advance booking days">
                <NumberStepper
                  min={1}
                  max={1095}
                  value={advance}
                  onValueChange={(n) => setAdvance(+n)}
                />
              </Field>
              <Field name="Last bookable night (optional)">
                <Input
                  type="date"
                  value={until}
                  onChange={(e) => setUntil(e.target.value)}
                />
              </Field>
              <Field name="Check-in from">
                <Input
                  type="time"
                  value={checkin}
                  onChange={(e) => setCheckin(e.target.value)}
                />
              </Field>
              <Field name="Same-day cutoff">
                <Input
                  type="time"
                  value={cutoff}
                  onChange={(e) => setCutoff(e.target.value)}
                />
              </Field>
              <Field name="Base cancellation policy">
                <Choice
                  value={v.cancellation_policy_id}
                  onValueChange={(n) => patch({ cancellation_policy_id: n })}
                >
                  {overview.policies.map((p) => (
                    <option key={p.id} value={p.id}>
                      {p.name}
                    </option>
                  ))}
                </Choice>
              </Field>
            </div>
          )}
          {step === 3 && (
            <div className="space-y-3">
              <Card className="p-4">
                <div className="flex justify-between">
                  <h3 className="text-xl font-semibold">{v.name}</h3>
                  <Badge variant="outline">Draft</Badge>
                </div>
                <p className="text-sm">{v.description}</p>
                <dl className="grid grid-cols-2 gap-3 mt-4 text-sm">
                  <dt>Inventory</dt>
                  <dd className="font-medium">
                    {pool?.name ?? "New dedicated pool"} · {v.tokens_required} /{" "}
                    {pool?.capacity ?? v.capacity} tokens
                  </dd>
                  <dt>Base rate</dt>
                  <dd className="font-medium">
                    {money(v.base_nightly_cents)} · {v.basis.replace("_", " ")}
                  </dd>
                  <dt>Effective from</dt>
                  <dd>{start}</dd>
                  <dt>Stay length</dt>
                  <dd>
                    {v.min_stay}–{v.max_stay} nights
                  </dd>
                  <dt>Booking window</dt>
                  <dd>
                    {advance} days{until ? " · until " + until : ""}
                  </dd>
                  <dt>Cancellation</dt>
                  <dd>
                    {
                      overview.policies.find(
                        (p) => p.id === v.cancellation_policy_id,
                      )?.name
                    }
                  </dd>
                </dl>
              </Card>
              <p className="domain-note">
                The engine will materialise priced nights and create the initial
                rate plan. You can configure seasons, fees, deposit, rate plans
                and closures before publication.
              </p>
            </div>
          )}
          {error && (
            <p role="alert" className="status-error-text text-sm">
              {error}
            </p>
          )}
          <div className="flex justify-between gap-2">
            <Button
              variant="outline"
              disabled={busy}
              onClick={() => (step ? setStep(step - 1) : setOpen(false))}
            >
              {step ? "Back" : "Cancel"}
            </Button>
            {step < 3 ? (
              <Button disabled={!valid} onClick={() => setStep(step + 1)}>
                Continue <ChevronRight size={16} />
              </Button>
            ) : (
              <Button disabled={busy} onClick={create}>
                {busy ? "Creating…" : "Create draft accommodation"}
              </Button>
            )}
          </div>
        </DialogContent>
      </Dialog>
    </>
  );
}
export function ListingDetails({
  room,
  overview,
  action,
}: {
  room: Room;
  overview: Overview;
  action: Action;
}) {
  const [v, setV] = useState({
    name: room.name,
    description: room.description,
    tokens_required: room.tokens_required,
    cancellation_policy_id: room.cancellation_policy_id,
  });
  const pool = overview.pools.find((p) => p.id === room.resource_pool_id);
  return (
    <Card className="space-y-3">
      <h3 className="section-title">Product details</h3>
      <div className="grid sm:grid-cols-2 gap-3">
        <Field name="Accommodation name">
          <Input
            value={v.name}
            onChange={(e) => setV({ ...v, name: e.target.value })}
          />
        </Field>
        <Field name="Description">
          <Input
            value={v.description}
            onChange={(e) => setV({ ...v, description: e.target.value })}
          />
        </Field>
        <div>
          <p className="field-label">Physical inventory</p>
          <strong className="text-sm">{pool?.name}</strong>
          <p className="domain-note">
            Pool association is fixed to protect booking history.
          </p>
        </div>
        <Field name="Base cancellation policy">
          <Choice
            value={v.cancellation_policy_id}
            onValueChange={(n) => setV({ ...v, cancellation_policy_id: n })}
          >
            {overview.policies.map((p) => (
              <option key={p.id} value={p.id}>
                {p.name}
              </option>
            ))}
          </Choice>
        </Field>
        <Field name="Tokens per booking">
          <NumberStepper
            min={1}
            max={pool?.capacity ?? 50}
            value={v.tokens_required}
            onValueChange={(n) => setV({ ...v, tokens_required: +n })}
          />
        </Field>
      </div>
      <Button onClick={() => action("/admin/rooms/" + room.id + "/details", v)}>
        Save details
      </Button>
    </Card>
  );
}
export function NewPolicy({ action }: { action: Action }) {
  const [name, setName] = useState(""),
    [template, setTemplate] = useState("flexible");
  return (
    <Card>
      <h3 className="section-title">Create cancellation policy</h3>
      <div className="grid sm:grid-cols-3 items-end gap-3">
        <Field name="Policy name">
          <Input value={name} onChange={(e) => setName(e.target.value)} />
        </Field>
        <Field name="Starting rules">
          <Choice value={template} onValueChange={setTemplate}>
            <option value="flexible">Standard flexible</option>
            <option value="strict">Strict non-refundable</option>
          </Choice>
        </Field>
        <Button
          disabled={!name.trim()}
          onClick={() =>
            action(
              "/admin/policies",
              {
                name,
                rules: {
                  tiers:
                    template === "strict"
                      ? [{ days: 0, refund_bps: 0 }]
                      : [
                          { days: 30, refund_bps: 10000 },
                          { days: 14, refund_bps: 5000 },
                          { days: 0, refund_bps: 0 },
                        ],
                  grace_hours: 24,
                  grace_threshold_hours: 72,
                },
              },
              "POST",
            )
          }
        >
          Create policy
        </Button>
      </div>
    </Card>
  );
}

export function ListingReadiness({
  room,
  overview,
}: {
  room: Room;
  overview: Overview;
}) {
  const c = room.pricing_config;
  const today = day(0),
    last = [
      day(c.max_advance_booking_days),
      c.bookable_until_date ?? day(c.max_advance_booking_days),
    ].sort()[0];
  const priced =
    c.base_rates === null ||
    c.base_rates.some((r) => r.start_date <= last) ||
    c.overrides.some((o) => o.date >= today && o.date <= last);
  const pool = overview.pools.find((p) => p.id === room.resource_pool_id),
    plans = overview.rate_plans.filter(
      (p) => p.room_type_id === room.id && p.active,
    );
  const items = [
    ["Listing details", !!room.name && !!room.description],
    ["Physical inventory", !!pool && pool.capacity >= room.tokens_required],
    ["Booking window", last >= today],
    ["Effective price", priced],
    [
      "Cancellation policy",
      overview.policies.some((p) => p.id === room.cancellation_policy_id),
    ],
    ["Active rate plan", plans.length > 0],
  ] as const;
  return (
    <Card className="space-y-3">
      <div className="flex justify-between flex-wrap items-center">
        <div>
          <h3 className="section-title">Listing readiness</h3>
          <p className="domain-note">
            The server rechecks publication requirements against the current
            rate calendar.
          </p>
        </div>
        <Badge variant={items.every(([, ok]) => ok) ? "default" : "outline"}>
          {items.filter(([, ok]) => ok).length} / {items.length} configured
        </Badge>
      </div>
      <div className="grid sm:grid-cols-3 gap-2">
        {items.map(([label, ok]) => (
          <div
            className="flex items-center gap-2 rounded-lg border p-2.5 text-sm"
            key={label}
          >
            {ok ? (
              <Check size={16} className="status-success-text" />
            ) : (
              <span className="status-warning-text">○</span>
            )}
            {label}
          </div>
        ))}
      </div>
      <div className="domain-note">
        Last bookable night: {last} · {plans.length} active plan(s) ·{" "}
        {c.seasons.length} season(s) · {c.addons.length} fee(s)
      </div>
    </Card>
  );
}
