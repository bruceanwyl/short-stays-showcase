"use client";
import { useState } from "react";
import { Choice, NumberStepper } from "@/components/ui/fields";
import { Label } from "@/components/ui/label";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Card } from "@/components/ui/card";
import { Badge } from "@/components/ui/badge";
import { type Policy, type Plan } from "@/lib/api";
export function PlanEditor({
  plan,
  room,
  policies,
  editable,
  onSave,
}: {
  plan: Plan;
  room: string;
  policies: Policy[];
  editable: boolean;
  onSave: (v: unknown) => void;
}) {
  const [v, setV] = useState(plan);
  return (
    <Card>
      <div className="flex justify-between">
        <span className="domain-note">{room}</span>
        <Badge variant={v.active ? "default" : "outline"}>
          {v.active ? "Active" : "Inactive"}
        </Badge>
      </div>
      <div className="grid grid-cols-2 gap-2 mt-2">
        <div className="col-span-2">
          <Label className="field-label">Rate plan</Label>
          <Input
            aria-label="Rate plan"
            disabled={!editable}
            value={v.name}
            onChange={(e) => setV({ ...v, name: e.target.value })}
          />
        </div>
        <div>
          <Label className="field-label">Adjustment type</Label>
          <Choice
            aria-label="Adjustment type"
            disabled={!editable}
            value={v.adjustment_type}
            onValueChange={(value) =>
              setV({ ...v, adjustment_type: value, adjustment_value: 0 })
            }
          >
            <option value="percentage_down">Percentage down</option>
            <option value="value_down">Value down</option>
            <option value="fixed">Fixed price / night</option>
          </Choice>
        </div>
        <div>
          <Label className="field-label">Adjustment (% or USD)</Label>
          <NumberStepper
            precision={2}
            aria-label="Adjustment (% or USD)"
            min={0}
            disabled={!editable}
            value={(v.adjustment_value ?? v.discount_basis_points) / 100}
            onValueChange={(value) =>
              setV({ ...v, adjustment_value: Math.round(+value * 100) })
            }
          />
        </div>
        <div>
          <Label className="field-label">Minimum lead days</Label>
          <NumberStepper
            aria-label="Minimum lead days"
            min={0}
            disabled={!editable}
            value={v.minimum_lead_days}
            onValueChange={(value) => setV({ ...v, minimum_lead_days: +value })}
          />
        </div>
        <div>
          <Label className="field-label">Minimum nights</Label>
          <NumberStepper
            aria-label="Minimum nights"
            min={1}
            disabled={!editable}
            value={v.minimum_nights}
            onValueChange={(value) => setV({ ...v, minimum_nights: +value })}
          />
        </div>
        <div className="col-span-2">
          <Label className="field-label">Policy override</Label>
          <Choice
            aria-label="Policy override"
            disabled={!editable}
            value={v.cancellation_policy_id ?? ""}
            onValueChange={(value) =>
              setV({ ...v, cancellation_policy_id: value || null })
            }
          >
            <option value="">Use check-in night</option>
            {policies.map((p) => (
              <option key={p.id} value={p.id}>
                {p.name}
              </option>
            ))}
          </Choice>
        </div>
      </div>
      {editable && (
        <div className="flex gap-2 mt-3">
          <Button
            variant="outline"
            size="sm"
            onClick={() => setV({ ...v, active: !v.active })}
          >
            {v.active ? "Set inactive" : "Set active"}
          </Button>
          <Button
            size="sm"
            onClick={() =>
              onSave({
                active: v.active,
                name: v.name,
                discount_basis_points: v.discount_basis_points,
                minimum_nights: v.minimum_nights,
                minimum_lead_days: v.minimum_lead_days,
                adjustment_type: v.adjustment_type,
                adjustment_value: v.adjustment_value,
                cancellation_policy_id: v.cancellation_policy_id,
              })
            }
          >
            Save rate plan
          </Button>
        </div>
      )}
    </Card>
  );
}
