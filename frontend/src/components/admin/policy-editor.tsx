"use client";
import { useState } from "react";
import { NumberStepper } from "@/components/ui/fields";
import { Label } from "@/components/ui/label";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Card } from "@/components/ui/card";
import { PolicyTimeline } from "@/components/cancellation-terms";
import { api, day, type Policy, type Cancellation } from "@/lib/api";
export function PolicyEditor({
  p,
  editable,
  token,
  onSave,
}: {
  p: Policy;
  editable: boolean;
  token: string;
  onSave: (v: unknown) => void;
}) {
  const [name, setName] = useState(p.name),
    [rules, setRules] = useState(p.rules),
    [arrival, setArrival] = useState(day(28)),
    [at, setAt] = useState(new Date().toISOString().slice(0, 16)),
    [booked, setBooked] = useState(""),
    [preview, setPreview] = useState<Cancellation | null>(null),
    [error, setError] = useState("");
  async function simulate() {
    try {
      setError("");
      setPreview(
        await api<Cancellation>("/admin/policy-preview", {
          method: "POST",
          token,
          body: {
            rules,
            check_in: arrival,
            at: at + ":00Z",
            booked_at: booked ? booked + ":00Z" : null,
          },
        }),
      );
    } catch (e) {
      setError((e as Error).message);
    }
  }
  return (
    <Card>
      <div className="flex justify-between items-center gap-2">
        <h4 className="font-semibold text-lg">{p.name}</h4>
        <span className="pill">
          Policy #{p.id} · revision #{p.active_revision_id} · {p.revisions}{" "}
          revisions
        </span>
      </div>
      <div className="grid lg:grid-cols-2 gap-6 mt-4">
        <div>
          <Label className="field-label">Policy name</Label>
          <Input
            aria-label="Policy name"
            value={name}
            disabled={!editable}
            onChange={(e) => setName(e.target.value)}
          />
          <div className="mt-4">
            <div className="grid grid-cols-[1fr_1fr_auto] gap-2 text-xs font-semibold mb-2">
              <span>Days before check-in</span>
              <span>Refund %</span>
              <span />
            </div>
            {rules.tiers.map((t, i) => (
              <div
                key={i}
                className="grid grid-cols-[1fr_1fr_auto] gap-2 my-1.5"
              >
                <NumberStepper
                  aria-label={"Tier " + (i + 1) + " days before check-in"}
                  min={0}
                  value={t.days}
                  disabled={!editable || i === rules.tiers.length - 1}
                  onValueChange={(value) =>
                    setRules({
                      ...rules,
                      tiers: rules.tiers.map((x, j) =>
                        i === j ? { ...x, days: +value } : x,
                      ),
                    })
                  }
                />
                <NumberStepper
                  precision={2}
                  aria-label={"Tier " + (i + 1) + " refund percentage"}
                  min={0}
                  max={100}
                  value={t.refund_bps / 100}
                  disabled={!editable || i === rules.tiers.length - 1}
                  onValueChange={(value) =>
                    setRules({
                      ...rules,
                      tiers: rules.tiers.map((x, j) =>
                        i === j
                          ? { ...x, refund_bps: Math.round(+value * 100) }
                          : x,
                      ),
                    })
                  }
                />
                {editable && (
                  <Button
                    size="sm"
                    variant="ghost"
                    disabled={i === rules.tiers.length - 1}
                    aria-label={"Remove tier " + (i + 1)}
                    onClick={() =>
                      setRules({
                        ...rules,
                        tiers: rules.tiers.filter((_, j) => j !== i),
                      })
                    }
                  >
                    ×
                  </Button>
                )}
              </div>
            ))}
          </div>
          {editable && (
            <Button
              size="sm"
              variant="outline"
              className="mt-2"
              onClick={() =>
                setRules({
                  ...rules,
                  tiers: [
                    {
                      days: (rules.tiers[0]?.days || 0) + 1,
                      refund_bps: 10000,
                    },
                    ...rules.tiers,
                  ],
                })
              }
            >
              Add tier
            </Button>
          )}
          <p className="domain-note mt-2">
            The final 0-day / 0% row represents the interval beginning at the
            previous refund deadline; it cannot be removed.
          </p>
          <div className="grid grid-cols-2 gap-3 mt-4">
            <div>
              <Label className="field-label">Grace hours</Label>
              <NumberStepper
                aria-label="Grace hours"
                min={0}
                disabled={!editable}
                value={rules.grace_hours}
                onValueChange={(value) =>
                  setRules({ ...rules, grace_hours: +value })
                }
              />
            </div>
            <div>
              <Label className="field-label">
                Grace eligibility (hours before stay)
              </Label>
              <NumberStepper
                aria-label="Grace eligibility (hours before stay)"
                min={0}
                disabled={!editable}
                value={rules.grace_threshold_hours}
                onValueChange={(value) =>
                  setRules({ ...rules, grace_threshold_hours: +value })
                }
              />
            </div>
          </div>
          {editable && (
            <Button
              size="sm"
              className="mt-4"
              onClick={() => onSave({ name, rules })}
            >
              Save new revision
            </Button>
          )}
        </div>
        <div className="rounded-xl bg-muted p-4">
          <h5 className="font-semibold">Timeline simulator</h5>
          <div className="mt-3">
            <Label className="field-label">
              Check-in date (property local)
            </Label>
            <Input
              aria-label="Check-in date (property local)"
              type="date"
              value={arrival}
              onChange={(e) => setArrival(e.target.value)}
            />
          </div>
          <div className="mt-3">
            <Label className="field-label">Evaluate at (UTC)</Label>
            <Input
              aria-label="Evaluate at (UTC)"
              type="datetime-local"
              value={at}
              onChange={(e) => setAt(e.target.value)}
            />
          </div>
          <div className="mt-3">
            <Label className="field-label">Booked at (UTC, optional)</Label>
            <Input
              aria-label="Booked at (UTC, optional)"
              type="datetime-local"
              value={booked}
              onChange={(e) => setBooked(e.target.value)}
            />
          </div>
          <Button
            size="sm"
            variant="outline"
            className="mt-3"
            disabled={!editable}
            onClick={simulate}
          >
            Preview rules
          </Button>
          {error && (
            <div className="text-sm status-error-text mt-2">{error}</div>
          )}
          {preview && <PolicyTimeline policy={preview} />}
        </div>
      </div>
    </Card>
  );
}
