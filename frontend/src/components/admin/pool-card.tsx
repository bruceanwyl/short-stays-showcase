"use client";
import { useState } from "react";
import { NumberStepper } from "@/components/ui/fields";
import {
  AlertDialog,
  AlertDialogTrigger,
  AlertDialogContent,
  AlertDialogTitle,
  AlertDialogDescription,
  AlertDialogCancel,
  AlertDialogAction,
} from "@/components/ui/alert-dialog";
import { Label } from "@/components/ui/label";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Card } from "@/components/ui/card";
import { type Pool } from "@/lib/api";
export function PoolCard({
  p,
  editable,
  onSave,
  removable,
  onDelete,
}: {
  p: Pool;
  editable: boolean;
  onSave: (v: unknown) => void;
  removable: boolean;
  onDelete: () => void;
}) {
  const [name, setName] = useState(p.name),
    [capacity, setCapacity] = useState(p.capacity);
  return (
    <Card>
      <div className="flex justify-between flex-wrap gap-3">
        <div>
          <h4 className="font-semibold">{p.name}</h4>
          <p className="domain-note">{p.capacity} capacity tokens</p>
        </div>
        {editable && (
          <div className="flex gap-2 items-end">
            <div>
              <Label className="field-label" htmlFor={"pool-name" + p.id}>
                Name
              </Label>
              <Input
                id={"pool-name" + p.id}
                value={name}
                onChange={(e) => setName(e.target.value)}
              />
            </div>
            <div className="w-36">
              <Label className="field-label" htmlFor={"pool-cap" + p.id}>
                Capacity
              </Label>
              <NumberStepper
                id={"pool-cap" + p.id}
                aria-label="Pool capacity"
                min={1}
                max={50}
                value={capacity}
                onValueChange={(value) => setCapacity(+value)}
              />
            </div>
            <Button size="sm" onClick={() => onSave({ name, capacity })}>
              Save
            </Button>
            {removable && (
              <AlertDialog>
                <AlertDialogTrigger asChild>
                  <Button size="sm" variant="outline">
                    Delete unused pool
                  </Button>
                </AlertDialogTrigger>
                <AlertDialogContent>
                  <AlertDialogTitle>Delete unused pool?</AlertDialogTitle>
                  <AlertDialogDescription>
                    The server permits deletion only when the pool has no
                    listings, closures or reservation history.
                  </AlertDialogDescription>
                  <div className="flex justify-end gap-2">
                    <AlertDialogCancel>Keep pool</AlertDialogCancel>
                    <AlertDialogAction onClick={onDelete}>
                      Delete pool
                    </AlertDialogAction>
                  </div>
                </AlertDialogContent>
              </AlertDialog>
            )}
          </div>
        )}
      </div>
      <div className="flex gap-1 overflow-x-auto py-4 mt-2">
        {p.calendar.map((d) => (
          <div
            key={d.night}
            className={
              "calendar-cell " +
              (d.available === 0
                ? "full"
                : d.available < d.capacity
                  ? "partial"
                  : "")
            }
            title={
              d.held +
              " held · " +
              d.confirmed +
              " confirmed · " +
              d.blocked +
              " blocked"
            }
          >
            <div className="text-xs font-medium">{d.night.slice(5)}</div>
            <div className="text-xl font-bold">{d.available}</div>
            <p className="text-[10px]">of {d.capacity}</p>
            <p className="text-[10px]">
              {d.held}H / {d.confirmed}C
            </p>
          </div>
        ))}
      </div>
      <div className="domain-note">
        H = temporary holds · C = confirmed · number shows available tokens
      </div>
    </Card>
  );
}
