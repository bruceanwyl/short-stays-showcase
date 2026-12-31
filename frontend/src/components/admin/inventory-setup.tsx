"use client";
import { useState } from "react";
import { Choice, NumberStepper } from "@/components/ui/fields";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Card } from "@/components/ui/card";
import {
  day,
  type Room,
  type Policy,
  type Adjustment,
  type Maintenance,
  type Pool,
} from "@/lib/api";

import { Field, Dollars } from "@/components/merchant-pricing";
export function MaintenanceEditor({
  pools,
  blocks,
  action,
}: {
  pools: Pool[];
  blocks: Maintenance[];
  action: (path: string, body: unknown, method?: string) => Promise<void>;
}) {
  const [editing, setEditing] = useState<string | null>(null);
  const [v, setV] = useState({
    resource_pool_id: pools[0]?.id ?? "",
    start_date: day(7),
    end_date: day(8),
    tokens: 1,
    reason: "Scheduled upkeep",
  });
  return (
    <Card>
      <h3 className="section-title mb-3">Manual closures &amp; maintenance</h3>
      {blocks.map((b) => (
        <div
          key={b.id}
          className="flex flex-wrap gap-3 items-center border-b py-2 text-sm"
        >
          <span>
            {pools.find((p) => p.id === b.resource_pool_id)?.name} ·{" "}
            {b.start_date} – {b.end_date} · {b.tokens} blocked · {b.reason}
          </span>
          <Button
            variant="outline"
            size="sm"
            onClick={() => {
              setEditing(b.id);
              setV(b);
            }}
          >
            Edit closure
          </Button>
          <Button
            variant="outline"
            size="sm"
            onClick={() =>
              action("/admin/maintenance/" + b.id, undefined, "DELETE")
            }
          >
            Remove closure
          </Button>
        </div>
      ))}
      <div className="grid sm:grid-cols-3 gap-2 mt-3">
        <Field name="Pool">
          <Choice
            disabled={editing !== null}
            value={v.resource_pool_id}
            onValueChange={(value) => setV({ ...v, resource_pool_id: value })}
          >
            {pools.map((p) => (
              <option value={p.id} key={p.id}>
                {p.name}
              </option>
            ))}
          </Choice>
        </Field>
        <Field name="Start night">
          <Input
            type="date"
            value={v.start_date}
            onChange={(e) => setV({ ...v, start_date: e.target.value })}
          />
        </Field>
        <Field name="End (exclusive)">
          <Input
            type="date"
            value={v.end_date}
            onChange={(e) => setV({ ...v, end_date: e.target.value })}
          />
        </Field>
        <Field name="Tokens blocked">
          <NumberStepper
            min={1}
            value={v.tokens}
            onValueChange={(value) => setV({ ...v, tokens: +value })}
          />
        </Field>
        <Field name="Reason">
          <Input
            value={v.reason}
            onChange={(e) => setV({ ...v, reason: e.target.value })}
          />
        </Field>
      </div>
      <Button
        size="sm"
        className="mt-3"
        onClick={() =>
          editing
            ? action("/admin/maintenance/" + editing, v, "PATCH")
            : action("/admin/maintenance", v, "POST")
        }
      >
        {editing ? "Update closure" : "Save closure"}
      </Button>
      {editing !== null && (
        <Button
          variant="ghost"
          onClick={() => {
            setEditing(null);
            setV({
              resource_pool_id: pools[0]?.id ?? "",
              start_date: day(7),
              end_date: day(8),
              tokens: 1,
              reason: "Scheduled upkeep",
            });
          }}
        >
          New closure
        </Button>
      )}
    </Card>
  );
}

export function CreateRatePlan({
  rooms,
  policies,
  action,
}: {
  rooms: Room[];
  policies: Policy[];
  action: (path: string, body: unknown, method?: string) => Promise<void>;
}) {
  const [v, setV] = useState({
    room_type_id: rooms[0]?.id ?? "",
    name: "Early bird",
    minimum_nights: 7,
    minimum_lead_days: 14,
    adjustment_type: "percentage_down",
    adjustment_value: 1000,
    cancellation_policy_id: null as string | null,
  });
  return (
    <Card>
      <h3 className="section-title mb-3">Add rate plan</h3>
      <div className="grid sm:grid-cols-3 gap-2">
        <Field name="Accommodation">
          <Choice
            value={v.room_type_id}
            onValueChange={(value) => setV({ ...v, room_type_id: value })}
          >
            {rooms.map((r) => (
              <option key={r.id} value={r.id}>
                {r.name}
              </option>
            ))}
          </Choice>
        </Field>
        <Field name="Plan name">
          <Input
            value={v.name}
            onChange={(e) => setV({ ...v, name: e.target.value })}
          />
        </Field>
        <Field name="Minimum nights">
          <NumberStepper
            min={1}
            value={v.minimum_nights}
            onValueChange={(value) => setV({ ...v, minimum_nights: +value })}
          />
        </Field>
        <Field name="Minimum lead days">
          <NumberStepper
            min={0}
            value={v.minimum_lead_days}
            onValueChange={(value) => setV({ ...v, minimum_lead_days: +value })}
          />
        </Field>
        <Field name="Adjustment">
          <Choice
            value={v.adjustment_type}
            onValueChange={(value) => setV({ ...v, adjustment_type: value })}
          >
            {["percentage_down", "value_down", "fixed"].map((t) => (
              <option key={t} value={t}>
                {t.replaceAll("_", " ")}
              </option>
            ))}
          </Choice>
        </Field>
        <Field
          name={v.adjustment_type === "percentage_down" ? "Percent" : "USD"}
        >
          <Dollars
            value={v.adjustment_value}
            onChange={(n) => setV({ ...v, adjustment_value: n })}
          />
        </Field>
        <Field name="Policy override">
          <Choice
            value={v.cancellation_policy_id ?? ""}
            onValueChange={(value) =>
              setV({ ...v, cancellation_policy_id: value || null })
            }
          >
            <option value="">Check-in night policy</option>
            {policies.map((p) => (
              <option key={p.id} value={p.id}>
                {p.name}
              </option>
            ))}
          </Choice>
        </Field>
      </div>
      <Button
        className="mt-3"
        size="sm"
        onClick={() => action("/admin/rate-plans", v, "POST")}
      >
        Add plan
      </Button>
    </Card>
  );
}

export function CreatePool({
  action,
}: {
  action: (path: string, body: unknown, method?: string) => Promise<void>;
}) {
  const [name, setName] = useState(""),
    [capacity, setCapacity] = useState(1);
  return (
    <Card>
      <h3 className="font-semibold">New physical inventory pool</h3>
      <div className="grid sm:grid-cols-3 items-end gap-3">
        <Field name="Pool name">
          <Input value={name} onChange={(e) => setName(e.target.value)} />
        </Field>
        <Field name="Capacity">
          <NumberStepper
            min={1}
            max={50}
            value={capacity}
            onValueChange={(n) => setCapacity(+n)}
          />
        </Field>
        <Button
          disabled={!name.trim()}
          onClick={() => action("/admin/pools", { name, capacity }, "POST")}
        >
          Create pool
        </Button>
      </div>
    </Card>
  );
}
