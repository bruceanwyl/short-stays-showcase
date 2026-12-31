"use client";
import {
  useState,
  useEffect,
  useId,
  cloneElement,
  isValidElement,
} from "react";
import { Choice, NumberStepper } from "@/components/ui/fields";
import { Checkbox } from "@/components/ui/checkbox";
import { Label } from "@/components/ui/label";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Card } from "@/components/ui/card";
import { Tabs, TabsList, TabsTrigger } from "@/components/ui/tabs";
import {
  api,
  day,
  money,
  type Room,
  type Policy,
  type PricingConfig,
  type Adjustment,
  type Pool,
  type CalendarResponse,
  type Cancellation,
} from "@/lib/api";
import { PolicyTimeline } from "@/components/cancellation-terms";

export function Field({
  name,
  children,
}: {
  name: string;
  children: React.ReactNode;
}) {
  const id = useId();
  return (
    <div className="min-w-0">
      <Label htmlFor={id} className="field-label">
        {name}
      </Label>
      {isValidElement(children)
        ? cloneElement(
            children as React.ReactElement<{
              id?: string;
              "aria-label"?: string;
            }>,
            { id, "aria-label": name },
          )
        : children}
    </div>
  );
}
export function Dollars({
  value,
  onChange,
  id,
  ...props
}: {
  value: number;
  onChange: (n: number) => void;
  id?: string;
  "aria-label"?: string;
}) {
  return (
    <NumberStepper
      {...props}
      id={id}
      precision={2}
      min={0}
      value={value / 100}
      onValueChange={(value) => onChange(Math.round(+value * 100))}
    />
  );
}
const adjustmentTypes = [
  "fixed",
  "percentage_up",
  "percentage_down",
  "value_up",
  "value_down",
];
const adjustment = (): Adjustment => ({
  days: [1, 2, 3, 4, 5, 6, 7],
  type: "value_up",
  value: 0,
  extra_type: "value_up",
  extra_value: 0,
  min_stay: null,
  max_stay: null,
  policy_id: null,
});
function AdjustmentEditor({
  value,
  change,
  season,
  policies,
  remove,
  up,
  down,
  perGuest,
}: {
  value: Adjustment;
  change: (a: Adjustment) => void;
  season: boolean;
  policies: Policy[];
  remove: () => void;
  up: () => void;
  down: () => void;
  perGuest: boolean;
}) {
  const v = value;
  const patch = (p: Partial<Adjustment>) => change({ ...v, ...p });
  return (
    <div className="rounded-lg border p-3 space-y-3">
      {season && (
        <div className="grid sm:grid-cols-3 gap-2">
          <Field name="Season name">
            <Input
              value={v.name ?? ""}
              onChange={(e) => patch({ name: e.target.value })}
            />
          </Field>
          <Field name="Start (inclusive)">
            <Input
              type="date"
              value={v.start ?? ""}
              onChange={(e) => patch({ start: e.target.value })}
            />
          </Field>
          <Field name="End (inclusive)">
            <Input
              type="date"
              value={v.end ?? ""}
              onChange={(e) => patch({ end: e.target.value })}
            />
          </Field>
        </div>
      )}
      <div className="flex flex-wrap gap-3 text-sm">
        {["Mon", "Tue", "Wed", "Thu", "Fri", "Sat", "Sun"].map((d, i) => (
          <Label key={d}>
            <Checkbox
              checked={v.days.includes(i + 1)}
              onCheckedChange={(checked) =>
                patch({
                  days:
                    checked === true
                      ? [...v.days, i + 1]
                      : v.days.filter((x) => x !== i + 1),
                })
              }
            />{" "}
            {d}
          </Label>
        ))}
      </div>
      <div className="grid sm:grid-cols-4 gap-2">
        <Field name="Nightly adjustment">
          <Choice
            value={v.type}
            onValueChange={(value) => patch({ type: value, value: 0 })}
          >
            {adjustmentTypes.map((t) => (
              <option key={t} value={t}>
                {t.replaceAll("_", " ")}
              </option>
            ))}
          </Choice>
        </Field>
        <Field name={v.type.startsWith("percentage") ? "Percent" : "USD"}>
          <Dollars value={v.value} onChange={(n) => patch({ value: n })} />
        </Field>
        {!perGuest && (
          <>
            <Field name="Extra guest adjustment">
              <Choice
                value={v.extra_type}
                onValueChange={(value) =>
                  patch({ extra_type: value, extra_value: 0 })
                }
              >
                {adjustmentTypes.map((t) => (
                  <option key={t} value={t}>
                    {t.replaceAll("_", " ")}
                  </option>
                ))}
              </Choice>
            </Field>
            <Field
              name={v.extra_type.startsWith("percentage") ? "Percent" : "USD"}
            >
              <Dollars
                value={v.extra_value}
                onChange={(n) => patch({ extra_value: n })}
              />
            </Field>
          </>
        )}
        <Field name="Min stay override">
          <NumberStepper
            min={1}
            value={v.min_stay ?? ""}
            onValueChange={(value) =>
              patch({ min_stay: value ? +value : null })
            }
          />
        </Field>
        <Field name="Max stay override">
          <NumberStepper
            min={1}
            value={v.max_stay ?? ""}
            onValueChange={(value) =>
              patch({ max_stay: value ? +value : null })
            }
          />
        </Field>
        <Field name="Cancellation override">
          <Choice
            value={v.policy_id ?? ""}
            onValueChange={(value) => patch({ policy_id: value || null })}
          >
            <option value="">Use base policy</option>
            {policies.map((p) => (
              <option key={p.id} value={p.id}>
                {p.name}
              </option>
            ))}
          </Choice>
        </Field>
      </div>
      {season && (
        <div className="flex flex-wrap gap-4">
          <Label>
            <Checkbox
              checked={!!v.closed_to_arrival}
              onCheckedChange={(x) => patch({ closed_to_arrival: x === true })}
            />{" "}
            Closed to arrival
          </Label>
          <Label>
            <Checkbox
              checked={!!v.closed_to_departure}
              onCheckedChange={(x) =>
                patch({ closed_to_departure: x === true })
              }
            />{" "}
            Closed to departure
          </Label>
        </div>
      )}
      <div className="flex gap-2">
        {season && (
          <>
            <Button size="sm" variant="outline" onClick={up}>
              Move up ↑
            </Button>
            <Button size="sm" variant="outline" onClick={down}>
              Move down ↓
            </Button>
          </>
        )}
        <Button size="sm" variant="ghost" onClick={remove}>
          Remove
        </Button>
      </div>
    </div>
  );
}
export function MerchantPricing({
  room,
  policies,
  token,
  save,
}: {
  room: Room;
  policies: Policy[];
  token: string;
  save: (p: PricingConfig) => Promise<void>;
}) {
  const [section, setSection] = useState("Settings");
  const [c, setC] = useState(room.pricing_config),
    [from, setFrom] = useState(day(0)),
    [calendar, setCalendar] = useState<CalendarResponse | null>(null),
    [arrival, setArrival] = useState(day(15)),
    [timeline, setTimeline] = useState<{
      policy_name: string;
      now_local: string;
      check_in_time: string;
      cancellation: Cancellation;
    } | null>(null),
    [error, setError] = useState("");
  const patch = (p: Partial<PricingConfig>) =>
    setC((old) => ({ ...old, ...p }));
  const load = async () => {
    try {
      const to = new Date(from + "T12:00:00Z");
      to.setUTCDate(to.getUTCDate() + 29);
      setCalendar(
        await api<CalendarResponse>(
          "/admin/rooms/" +
            room.id +
            "/calendar?" +
            new URLSearchParams({
              start_date: from,
              end_date: to.toISOString().slice(0, 10),
            }),
          { token },
        ),
      );
      setError("");
    } catch (e) {
      setError((e as Error).message);
    }
  };
  const preview = async () => {
    try {
      setTimeline(
        await api("/admin/rooms/" + room.id + "/timeline?check_in=" + arrival, {
          token,
        }),
      );
      setError("");
    } catch (e) {
      setError((e as Error).message);
    }
  };
  useEffect(() => {
    load();
  }, [from, room.id]);
  const move = (key: "seasons" | "dow", index: number, delta: number) => {
    const list = [...c[key]],
      to = index + delta;
    if (to < 0 || to >= list.length) {
      return;
    }
    [list[index], list[to]] = [list[to], list[index]];
    patch({ [key]: list });
  };
  return (
    <Card className="space-y-5">
      <h3 className="section-title">{room.name} · Configuration</h3>
      <Tabs value={section} onValueChange={setSection}>
        <TabsList className="flex h-auto flex-wrap justify-start">
          {[
            "Settings",
            "Presentation",
            "Base rates",
            "Weekdays",
            "Seasons",
            "Overrides",
            "Fees",
            "Calendar",
          ].map((tab) => (
            <TabsTrigger key={tab} value={tab}>
              {tab}
            </TabsTrigger>
          ))}
        </TabsList>
      </Tabs>
      {section === "Settings" && (
        <>
          <div className="grid sm:grid-cols-3 gap-3">
            <Field name="Pricing basis">
              <Choice
                value={c.basis}
                onValueChange={(value) =>
                  patch({ basis: value as PricingConfig["basis"] })
                }
              >
                <option value="per_room">Per room / night</option>
                <option value="per_guest">Per guest / night</option>
              </Choice>
            </Field>
            <Field name="Maximum guests (blank = unlimited)">
              <NumberStepper
                min={1}
                value={c.max_guests ?? ""}
                onValueChange={(value) =>
                  patch({ max_guests: value ? +value : null })
                }
              />
            </Field>
            {c.basis === "per_room" && c.base_rates === null && (
              <>
                <Field name="Included guests">
                  <NumberStepper
                    min={1}
                    value={c.included_guests}
                    onValueChange={(value) =>
                      patch({ included_guests: +value })
                    }
                  />
                </Field>
                <Field name="Extra guest / night (USD)">
                  <Dollars
                    value={c.extra_guest_cents}
                    onChange={(n) => patch({ extra_guest_cents: n })}
                  />
                </Field>
              </>
            )}
            <Field name="Check-in from">
              <Input
                type="time"
                value={c.check_in_time}
                onChange={(e) => patch({ check_in_time: e.target.value })}
              />
            </Field>
            <Field name="Check-out by">
              <Input
                type="time"
                value={c.check_out_time}
                onChange={(e) => patch({ check_out_time: e.target.value })}
              />
            </Field>
            <Field name="Same-day cutoff">
              <Input
                type="time"
                value={c.cutoff}
                onChange={(e) => patch({ cutoff: e.target.value })}
              />
            </Field>
            <Field name="Damage deposit">
              <Choice
                value={c.deposit_mode}
                onValueChange={(value) => patch({ deposit_mode: value })}
              >
                <option value="none">None</option>
                <option value="offline">Collected offline</option>
                <option value="charge_and_refund">Charge and refund</option>
              </Choice>
            </Field>
            <Field name="Deposit amount (USD)">
              <Dollars
                value={c.deposit_cents}
                onChange={(n) => patch({ deposit_cents: n })}
              />
            </Field>
            <Label className="text-sm self-center">
              <Checkbox
                checked={c.redact_address}
                onCheckedChange={(checked) =>
                  patch({ redact_address: checked === true })
                }
              />{" "}
              Redact exact street address
            </Label>
          </div>
          <div className="border-t pt-4">
            <h4 className="font-semibold">Booking window</h4>
            <p className="domain-note mb-3">
              The earlier of the rolling advance limit and the fixed last
              bookable night applies. Checkout may occur the following morning.
            </p>
            <div className="grid sm:grid-cols-2 gap-3">
              <Field name="Maximum advance booking days">
                <NumberStepper
                  min={1}
                  max={1095}
                  value={c.max_advance_booking_days}
                  onValueChange={(n) => patch({ max_advance_booking_days: +n })}
                />
              </Field>
              <Field name="Last bookable night (optional)">
                <Input
                  type="date"
                  value={c.bookable_until_date ?? ""}
                  onChange={(e) =>
                    patch({ bookable_until_date: e.target.value || null })
                  }
                />
              </Field>
            </div>
          </div>
        </>
      )}
      {section === "Presentation" && (
        <section className="space-y-4">
          <h4 className="font-semibold">Location and guest-facing details</h4>
          <p className="domain-note">
            Use fictional details in this portfolio demo. If redacted, the
            address is revealed only after confirmation.
          </p>
          <div className="grid sm:grid-cols-2 gap-3">
            <Field name="Street address">
              <Input
                value={c.address}
                onChange={(e) => patch({ address: e.target.value })}
              />
            </Field>
            <Field name="Locality">
              <Input
                value={c.locality}
                onChange={(e) => patch({ locality: e.target.value })}
              />
            </Field>
          </div>
          <Label>
            <Checkbox
              checked={c.redact_address}
              onCheckedChange={(x) => patch({ redact_address: x === true })}
            />{" "}
            Hide exact address until booking is confirmed
          </Label>
          <h4 className="font-semibold">Amenities</h4>
          <div className="flex flex-wrap gap-3">
            {[
              "Wi-Fi",
              "Air conditioning",
              "Private terrace",
              "Kitchen",
              "Pool",
              "Parking",
              "Laundry",
              "Sea view",
              "Workspace",
              "Accessible entrance",
            ].map((a) => (
              <Label key={a}>
                <Checkbox
                  checked={c.amenities.includes(a)}
                  onCheckedChange={(x) =>
                    patch({
                      amenities:
                        x === true
                          ? [...c.amenities, a]
                          : c.amenities.filter((b) => b !== a),
                    })
                  }
                />
                {a}
              </Label>
            ))}
          </div>
          <h4 className="font-semibold">Sleeping arrangements</h4>
          {c.sleeping_spaces.map((space, i) => {
            const change = (v: typeof space) =>
              patch({
                sleeping_spaces: c.sleeping_spaces.map((s, j) =>
                  i === j ? v : s,
                ),
              });
            return (
              <div className="border p-3 rounded-lg space-y-2" key={i}>
                <Field name="Sleeping space">
                  <Input
                    value={space.name}
                    onChange={(e) => change({ ...space, name: e.target.value })}
                  />
                </Field>
                {space.beds.map((bed, j) => (
                  <div key={j} className="flex gap-2 items-end">
                    <Field name="Bed type">
                      <Choice
                        value={bed.type}
                        onValueChange={(n) =>
                          change({
                            ...space,
                            beds: space.beds.map((b, k) =>
                              j === k ? { ...b, type: n } : b,
                            ),
                          })
                        }
                      >
                        {[
                          "king",
                          "queen",
                          "double",
                          "single",
                          "bunk",
                          "sofa",
                        ].map((b) => (
                          <option key={b}>{b}</option>
                        ))}
                      </Choice>
                    </Field>
                    <Field name="Quantity">
                      <NumberStepper
                        min={1}
                        max={10}
                        value={bed.quantity}
                        onValueChange={(n) =>
                          change({
                            ...space,
                            beds: space.beds.map((b, k) =>
                              j === k ? { ...b, quantity: +n } : b,
                            ),
                          })
                        }
                      />
                    </Field>
                    <Button
                      variant="outline"
                      disabled={space.beds.length === 1}
                      onClick={() =>
                        change({
                          ...space,
                          beds: space.beds.filter((_, k) => j !== k),
                        })
                      }
                    >
                      Remove bed
                    </Button>
                  </div>
                ))}
                <Button
                  variant="outline"
                  onClick={() =>
                    change({
                      ...space,
                      beds: [...space.beds, { type: "single", quantity: 1 }],
                    })
                  }
                >
                  Add bed type
                </Button>{" "}
                <Button
                  variant="ghost"
                  onClick={() =>
                    patch({
                      sleeping_spaces: c.sleeping_spaces.filter(
                        (_, j) => i !== j,
                      ),
                    })
                  }
                >
                  Remove space
                </Button>
              </div>
            );
          })}
          <Button
            variant="outline"
            onClick={() =>
              patch({
                sleeping_spaces: [
                  ...c.sleeping_spaces,
                  {
                    name: "Bedroom " + (c.sleeping_spaces.length + 1),
                    beds: [{ type: "king", quantity: 1 }],
                  },
                ],
              })
            }
          >
            Add sleeping space
          </Button>
        </section>
      )}
      {section === "Base rates" && (
        <section className="space-y-3">
          <h4 className="font-semibold">Effective-dated base rates</h4>
          <p className="domain-note">
            Each rate starts on its effective date, continuing until the next
            starts. Nights before the first row cannot be booked. Included
            guests and minimum/maximum stay are resolved for each applicable
            night.
          </p>
          {c.base_rates === null ? (
            <>
              <p className="text-sm">
                Legacy continuous base rate: {money(room.base_nightly_cents)}.
                Convert it to a dated schedule to define future price changes.
              </p>
              <Button
                variant="outline"
                onClick={() =>
                  patch({
                    base_rates: [
                      {
                        start_date: day(0),
                        nightly_cents: room.base_nightly_cents,
                        extra_guest_cents: c.extra_guest_cents,
                        included_guests: c.included_guests,
                        min_stay: room.min_stay,
                        max_stay: room.max_stay,
                      },
                    ],
                  })
                }
              >
                Create effective rate schedule
              </Button>
            </>
          ) : (
            <>
              {c.base_rates.map((r, i) => {
                const edit = (v: Partial<typeof r>) =>
                  patch({
                    base_rates: c.base_rates!.map((x, j) =>
                      i === j ? { ...x, ...v } : x,
                    ),
                  });
                return (
                  <div
                    key={i}
                    className="border rounded-lg p-3 grid sm:grid-cols-3 gap-3"
                  >
                    <Field name="Effective from">
                      <Input
                        type="date"
                        value={r.start_date}
                        onChange={(e) => edit({ start_date: e.target.value })}
                      />
                    </Field>
                    <Field name="USD / night">
                      <Dollars
                        value={r.nightly_cents}
                        onChange={(n) => edit({ nightly_cents: n })}
                      />
                    </Field>
                    <Field name="Extra guest / night USD">
                      <Dollars
                        value={r.extra_guest_cents}
                        onChange={(n) => edit({ extra_guest_cents: n })}
                      />
                    </Field>
                    <Field name="Included guests">
                      <NumberStepper
                        min={1}
                        max={50}
                        value={r.included_guests}
                        onValueChange={(n) => edit({ included_guests: +n })}
                      />
                    </Field>
                    <Field name="Minimum stay">
                      <NumberStepper
                        min={1}
                        max={30}
                        value={r.min_stay}
                        onValueChange={(n) => edit({ min_stay: +n })}
                      />
                    </Field>
                    <Field name="Maximum stay">
                      <NumberStepper
                        min={1}
                        max={30}
                        value={r.max_stay}
                        onValueChange={(n) => edit({ max_stay: +n })}
                      />
                    </Field>
                    <Button
                      size="sm"
                      variant="outline"
                      onClick={() =>
                        patch({
                          base_rates: c.base_rates!.filter((_, j) => j !== i),
                        })
                      }
                    >
                      Remove rate
                    </Button>
                  </div>
                );
              })}
              <Button
                variant="outline"
                onClick={() =>
                  patch({
                    base_rates: [
                      ...c.base_rates!,
                      {
                        start_date: day(30),
                        nightly_cents: room.base_nightly_cents,
                        extra_guest_cents: c.extra_guest_cents,
                        included_guests: c.included_guests,
                        min_stay: room.min_stay,
                        max_stay: room.max_stay,
                      },
                    ],
                  })
                }
              >
                Add effective rate
              </Button>
            </>
          )}
        </section>
      )}

      {(["dow", "seasons"] as const)
        .filter((key) => section === (key === "dow" ? "Weekdays" : "Seasons"))
        .map((key) => (
          <section key={key} className="space-y-2">
            <h4 className="font-semibold">
              {key === "dow"
                ? "Day-of-week rules"
                : "Seasons & events (top priority wins)"}
            </h4>
            {c[key].map((v, i) => (
              <AdjustmentEditor
                key={i}
                value={v}
                change={(a) =>
                  patch({ [key]: c[key].map((x, j) => (i === j ? a : x)) })
                }
                season={key === "seasons"}
                policies={policies}
                remove={() =>
                  patch({ [key]: c[key].filter((_, j) => j !== i) })
                }
                up={() => move(key, i, -1)}
                down={() => move(key, i, 1)}
                perGuest={c.basis === "per_guest"}
              />
            ))}
            <Button
              size="sm"
              variant="outline"
              onClick={() =>
                patch({
                  [key]: [
                    ...c[key],
                    {
                      ...adjustment(),
                      ...(key === "seasons"
                        ? { name: "New season", start: day(14), end: day(27) }
                        : {}),
                    },
                  ],
                })
              }
            >
              Add {key === "dow" ? "weekday rule" : "season"}
            </Button>
          </section>
        ))}
      {section === "Overrides" && (
        <section className="space-y-2">
          <h4 className="font-semibold">Manual nightly price overrides</h4>
          {c.overrides.map((o, i) => (
            <div key={i} className="flex gap-2 items-end">
              <Field name="Date">
                <Input
                  type="date"
                  value={o.date}
                  onChange={(e) =>
                    patch({
                      overrides: c.overrides.map((x, j) =>
                        i === j ? { ...x, date: e.target.value } : x,
                      ),
                    })
                  }
                />
              </Field>
              <Field name="USD">
                <Dollars
                  value={o.cents}
                  onChange={(n) =>
                    patch({
                      overrides: c.overrides.map((x, j) =>
                        i === j ? { ...x, cents: n } : x,
                      ),
                    })
                  }
                />
              </Field>
              <Label>
                <Checkbox
                  checked={!!o.closed_to_arrival}
                  onCheckedChange={(x) =>
                    patch({
                      overrides: c.overrides.map((r, j) =>
                        j === i ? { ...r, closed_to_arrival: x === true } : r,
                      ),
                    })
                  }
                />{" "}
                No arrivals
              </Label>
              <Label>
                <Checkbox
                  checked={!!o.closed_to_departure}
                  onCheckedChange={(x) =>
                    patch({
                      overrides: c.overrides.map((r, j) =>
                        j === i ? { ...r, closed_to_departure: x === true } : r,
                      ),
                    })
                  }
                />{" "}
                No departures
              </Label>
              <Button
                variant="ghost"
                onClick={() =>
                  patch({ overrides: c.overrides.filter((_, j) => i !== j) })
                }
              >
                Remove
              </Button>
            </div>
          ))}
          <Button
            size="sm"
            variant="outline"
            onClick={() =>
              patch({
                overrides: [
                  ...c.overrides,
                  { date: day(7), cents: room.base_nightly_cents },
                ],
              })
            }
          >
            Add manual override
          </Button>
        </section>
      )}
      {section === "Fees" && (
        <section className="space-y-2">
          <h4 className="font-semibold">Add-ons and fees</h4>
          {c.addons.map((a, i) => {
            const edit = (p: Partial<typeof a>) =>
              patch({
                addons: c.addons.map((x, j) => (i === j ? { ...x, ...p } : x)),
              });
            return (
              <div
                key={a.id}
                className="grid sm:grid-cols-4 gap-2 border rounded p-3"
              >
                <Field name="Name">
                  <Input
                    value={a.name}
                    onChange={(e) => edit({ name: e.target.value })}
                  />
                </Field>
                <Field name="Calculation">
                  <Choice
                    value={a.type}
                    onValueChange={(value) => edit({ type: value })}
                  >
                    {[
                      "per_stay",
                      "per_night",
                      "per_person",
                      "per_person_night",
                      "percentage",
                    ].map((t) => (
                      <option key={t} value={t}>
                        {t.replaceAll("_", " ")}
                      </option>
                    ))}
                  </Choice>
                </Field>
                <Field name={a.type === "percentage" ? "Percent" : "USD"}>
                  <Dollars
                    value={a.value}
                    onChange={(n) => edit({ value: n })}
                  />
                </Field>
                <div className="text-sm">
                  <Label className="block">
                    <Checkbox
                      checked={a.mandatory}
                      onCheckedChange={(checked) =>
                        edit({ mandatory: checked === true })
                      }
                    />{" "}
                    Mandatory
                  </Label>
                  <Label className="block">
                    <Checkbox
                      checked={a.pay_at_property}
                      onCheckedChange={(checked) =>
                        edit({ pay_at_property: checked === true })
                      }
                    />{" "}
                    Pay at property
                  </Label>
                  <Button
                    size="sm"
                    variant="ghost"
                    onClick={() =>
                      patch({ addons: c.addons.filter((_, j) => i !== j) })
                    }
                  >
                    Remove
                  </Button>
                </div>
              </div>
            );
          })}
          <Button
            size="sm"
            variant="outline"
            onClick={() =>
              patch({
                addons: [
                  ...c.addons,
                  {
                    id: crypto.randomUUID(),
                    name: "New extra",
                    type: "per_stay",
                    value: 0,
                    mandatory: false,
                    pay_at_property: false,
                  },
                ],
              })
            }
          >
            Add fee
          </Button>
        </section>
      )}
      {section !== "Calendar" && (
        <Button
          onClick={async () => {
            await save(c);
            await load();
            await preview();
          }}
        >
          Save rules &amp; rebuild rates
        </Button>
      )}
      {section === "Calendar" && (
        <>
          <div className="border-t pt-4">
            <h4 className="font-semibold">
              Materialised rates calendar · 30 nights
            </h4>
            <div className="flex gap-2 my-2">
              <Input
                type="date"
                value={from}
                onChange={(e) => setFrom(e.target.value)}
              />
              <Button variant="outline" onClick={load}>
                Refresh
              </Button>
            </div>
            <div className="grid grid-cols-5 sm:grid-cols-7 gap-1">
              {calendar?.days.map((d) => (
                <div key={d.date} className="border rounded p-2 text-xs">
                  <div>{d.date.slice(5)}</div>
                  <strong>
                    {d.price_cents == null ? "—" : money(d.price_cents)}
                  </strong>
                  <p>
                    {d.state === "outside"
                      ? "Outside booking window"
                      : d.state === "past"
                        ? "Past night"
                        : d.price_cents === null
                          ? "No effective rate"
                          : d.available_units + " left"}
                  </p>
                  {d.price_cents !== null && (
                    <p>
                      {d.min_stay}–{d.max_stay} nights · {d.included_guests}{" "}
                      included
                    </p>
                  )}
                  {d.closed_to_arrival && (
                    <p className="status-warning-text">No arrivals</p>
                  )}
                  {d.closed_to_departure && (
                    <p className="status-warning-text">No departures</p>
                  )}
                </div>
              ))}
            </div>
          </div>
          <div className="border-t pt-4">
            <h4 className="font-semibold">
              Live cancellation timeline (check-in night)
            </h4>
            <div className="flex flex-wrap gap-2 my-2">
              {[
                ["Same day", 0],
                ["Next day", 1],
                ["14-day", 14],
                ["30-day", 30],
              ].map(([label, n]) => (
                <Button
                  key={label}
                  variant="outline"
                  size="sm"
                  onClick={() => setArrival(day(Number(n)))}
                >
                  {label}
                </Button>
              ))}
            </div>
            <div className="flex gap-2">
              <Input
                type="date"
                value={arrival}
                onChange={(e) => setArrival(e.target.value)}
              />
              <Button variant="outline" onClick={preview}>
                Refresh timeline
              </Button>
            </div>
            {timeline && (
              <>
                <p className="text-sm mt-2">
                  {timeline.now_local} · Check-in {timeline.check_in_time} ·{" "}
                  {timeline.policy_name}
                </p>
                <PolicyTimeline policy={timeline.cancellation} />
              </>
            )}
          </div>
        </>
      )}
      {error && (
        <p role="alert" className="status-error-text">
          {error}
        </p>
      )}
    </Card>
  );
}
