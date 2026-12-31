"use client";
import { useState } from "react";
import { Choice, NumberStepper } from "@/components/ui/fields";
import { Label } from "@/components/ui/label";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Card } from "@/components/ui/card";
import { type Policy, type Room } from "@/lib/api";
export function RoomEditor({
  room,
  policies,
  editable,
  onSave,
}: {
  room: Room;
  policies: Policy[];
  editable: boolean;
  onSave: (v: unknown) => void;
}) {
  const [v, setV] = useState(room);
  return (
    <Card>
      <h4 className="font-semibold mb-3">{room.name}</h4>
      <div className="grid md:grid-cols-5 gap-3">
        <div>
          <Label className="field-label">Name</Label>
          <Input
            aria-label="Name"
            value={v.name}
            disabled={!editable}
            onChange={(e) => setV({ ...v, name: e.target.value })}
          />
        </div>
        <div>
          <Label className="field-label">Base USD / night</Label>
          <NumberStepper
            precision={2}
            aria-label="Base USD / night"
            min={1}
            value={v.base_nightly_cents / 100}
            disabled={!editable}
            onValueChange={(value) =>
              setV({ ...v, base_nightly_cents: Math.round(+value * 100) })
            }
          />
        </div>
        <div>
          <Label className="field-label">Minimum stay</Label>
          <NumberStepper
            aria-label="Minimum stay"
            min={1}
            disabled={!editable}
            value={v.min_stay}
            onValueChange={(value) => setV({ ...v, min_stay: +value })}
          />
        </div>
        <div>
          <Label className="field-label">Maximum stay</Label>
          <NumberStepper
            aria-label="Maximum stay"
            min={1}
            max={30}
            disabled={!editable}
            value={v.max_stay}
            onValueChange={(value) => setV({ ...v, max_stay: +value })}
          />
        </div>
        <div>
          <Label className="field-label">Base policy</Label>
          <Choice
            aria-label="Base policy"
            value={v.cancellation_policy_id}
            disabled={!editable}
            onValueChange={(value) =>
              setV({ ...v, cancellation_policy_id: value })
            }
          >
            {policies.map((p) => (
              <option key={p.id} value={p.id}>
                {p.name}
              </option>
            ))}
          </Choice>
        </div>
      </div>
      {editable && (
        <Button
          className="mt-3"
          size="sm"
          onClick={() =>
            onSave({
              name: v.name,
              base_nightly_cents: v.base_nightly_cents,
              min_stay: v.min_stay,
              max_stay: v.max_stay,
              cancellation_policy_id: v.cancellation_policy_id,
            })
          }
        >
          Save base rate
        </Button>
      )}
      <p className="domain-note mt-2">
        Materialised daily rates take precedence over base rates.
      </p>
    </Card>
  );
}
