"use client";
import { useEffect, useState, useRef } from "react";
import {
  Check,
  CheckCircle2,
  AlertTriangle,
  XCircle,
  Clock3,
} from "lucide-react";
import {
  Dialog,
  DialogTrigger,
  DialogContent,
  DialogHeader,
  DialogTitle,
  DialogDescription,
} from "@/components/ui/dialog";
import {
  AlertDialog,
  AlertDialogTrigger,
  AlertDialogContent,
  AlertDialogHeader,
  AlertDialogTitle,
  AlertDialogDescription,
  AlertDialogFooter,
  AlertDialogCancel,
  AlertDialogAction,
} from "@/components/ui/alert-dialog";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { type Cancellation } from "@/lib/api";

export const toneClass = (tone: string) => "policy-" + tone;
function TierIcon({ tone }: { tone: string }) {
  const Icon =
    tone === "full_refund"
      ? CheckCircle2
      : tone === "partial_refund"
        ? AlertTriangle
        : XCircle;
  return (
    <Icon aria-hidden="true" className={"size-4 shrink-0 " + toneClass(tone)} />
  );
}
export function TierSentence({ policy }: { policy: Cancellation }) {
  const t = policy.display_tier;
  return (
    <div className="flex items-start gap-2">
      <TierIcon tone={t.tone} />
      <div>
        <strong className={toneClass(t.tone)}>
          {t.refund_bps === 10000
            ? "Free cancellation."
            : t.refund_bps > 0
              ? "Partial refund."
              : "Non-refundable."}
        </strong>{" "}
        {t.refund_bps === 10000
          ? "Cancel before " + t.display_cutoff_local + " for a full refund."
          : t.refund_bps > 0
            ? "Cancel before " +
              t.display_cutoff_local +
              " for a " +
              t.refund_bps / 100 +
              "% refund."
            : "You will be charged the total price if you cancel."}
      </div>
    </div>
  );
}
export function LiveCutoff({
  policy,
  onBoundary,
}: {
  policy: Cancellation;
  onBoundary?: () => void;
}) {
  const [elapsed, setElapsed] = useState(0);
  const refreshed = useRef(false);
  const key =
    policy.evaluated_at +
    ":" +
    policy.display_tier.cutoff_at +
    ":" +
    policy.grace_eligible;
  useEffect(() => {
    const start = Date.now();
    refreshed.current = false;
    setElapsed(0);
    const t = setInterval(
      () => setElapsed(Math.floor((Date.now() - start) / 1000)),
      1000,
    );
    return () => clearInterval(t);
  }, [key]);
  const remaining = Math.max(0, policy.seconds_until_cutoff - elapsed);
  const base = Date.parse(policy.evaluated_at);
  const thresholds = [
    Date.parse(policy.tier.cutoff_at),
    Date.parse(policy.display_tier.cutoff_at),
  ];
  if (policy.grace_eligible) {
    thresholds.push(
      Date.parse(policy.check_in_at) -
        policy.grace_threshold_hours * 3600000 +
        1000,
    );
    if (policy.display_tier.refund_bps === 10000) {
      thresholds.push(
        Date.parse(policy.display_tier.cutoff_at) -
          policy.grace_hours * 3600000,
      );
    }
  }
  const crossed = thresholds.some(
    (t) => t > base && t <= base + elapsed * 1000,
  );
  useEffect(() => {
    if (crossed && !refreshed.current && onBoundary) {
      refreshed.current = true;
      onBoundary();
    }
  }, [crossed, onBoundary]);
  if (
    policy.display_advanced ||
    policy.display_tier.refund_bps === 0 ||
    remaining > 86400 ||
    remaining === 0
  ) {
    return null;
  }
  const subject =
    policy.display_tier.refund_bps === 10000
      ? "Free cancellation"
      : "The " + policy.display_tier.refund_bps / 100 + "% refund window";
  const time =
    remaining <= 3600
      ? Math.floor(remaining / 60) +
        ":" +
        String(remaining % 60).padStart(2, "0")
      : Math.ceil(remaining / 3600) + " hours";
  return (
    <p className="mt-2 flex items-center gap-1.5 text-xs font-semibold text-[#9a6200]">
      <Clock3 className="size-4" />
      {subject} ends in <span className="tabular-nums">{time}</span>.
    </p>
  );
}
export function GraceNote({ policy }: { policy: Cancellation }) {
  if (!policy.grace_visible) {
    return null;
  }
  return (
    <div className="policy-grace rounded-md p-3 text-sm flex items-start gap-2">
      <CheckCircle2 className="size-4 shrink-0 mt-0.5" />
      <div>
        <strong>Risk-free booking.</strong>{" "}
        {policy.grace_ends_local
          ? "You may cancel for free before " + policy.grace_ends_local + "."
          : "You may cancel for free within " +
            policy.grace_hours +
            " hours of booking."}
        <p className="text-xs mt-1">
          Applies when booked at least {policy.grace_threshold_hours} hours
          before check-in.
        </p>
      </div>
    </div>
  );
}
export function PolicyTimeline({ policy }: { policy: Cancellation }) {
  return (
    <div className="space-y-3 text-sm">
      <p className="text-muted-foreground">
        Check-in:{" "}
        <strong className="text-foreground">{policy.check_in_local}</strong>
      </p>
      <TierSentence policy={policy} />
      <GraceNote policy={policy} />
      {policy.timeline.length === 1 ? (
        <p className="text-muted-foreground">
          This policy has no refundable tier ladder.
        </p>
      ) : (
        <ol className="space-y-1.5">
          {policy.timeline.map((t) => (
            <li
              key={t.days}
              className={
                "flex flex-wrap justify-between gap-2 rounded-md px-3 py-2 border border-border " +
                (t.status === "Missed"
                  ? "policy-row-missed"
                  : t.status === "Active"
                    ? "policy-row-active " + toneClass(t.tone)
                    : "text-muted-foreground")
              }
            >
              <div className="flex items-start gap-2">
                {t.status === "Active" && <TierIcon tone={t.tone} />}
                <span>
                  {t.refund_bps === 0
                    ? "From " + t.display_cutoff_local + ": non-refundable"
                    : "Before " +
                      t.display_cutoff_local +
                      ": " +
                      (t.refund_bps === 10000
                        ? "full refund"
                        : t.refund_bps / 100 + "% refund")}
                </span>
              </div>
              <Badge
                variant={t.status === "Active" ? "secondary" : "outline"}
                className={t.status === "Active" ? toneClass(t.tone) : ""}
              >
                {t.status}
              </Badge>
            </li>
          ))}
        </ol>
      )}
      {policy.display_advanced && (
        <p className="text-xs text-muted-foreground">
          The booking-grace window supersedes the expiring full-refund window;
          contractual refund calculations are unchanged.
        </p>
      )}
      <p className="text-xs text-muted-foreground">
        All cutoffs are in property local time ({policy.timezone}).
      </p>
    </div>
  );
}
export function PolicyDetails({
  policy,
  name,
  label = "View policy details",
}: {
  policy: Cancellation;
  name: string;
  label?: string;
}) {
  return (
    <Dialog>
      <DialogTrigger asChild>
        <Button
          type="button"
          variant="link"
          className="p-0 h-auto font-medium underline underline-offset-2"
        >
          {label}
        </Button>
      </DialogTrigger>
      <DialogContent className="bg-card max-h-[85vh] overflow-y-auto">
        <DialogHeader>
          <DialogTitle>Cancellation policy details</DialogTitle>
          <DialogDescription>{name}</DialogDescription>
        </DialogHeader>
        <PolicyTimeline policy={policy} />
      </DialogContent>
    </Dialog>
  );
}
export function CancelConfirmation({
  label,
  small = false,
  disabled,
  onConfirm,
}: {
  label: string;
  small?: boolean;
  disabled?: boolean;
  onConfirm: () => void;
}) {
  return (
    <AlertDialog>
      <AlertDialogTrigger asChild>
        <Button
          variant="outline"
          size={small ? "sm" : "default"}
          disabled={disabled}
          className={small ? "" : "w-full"}
        >
          {label}
        </Button>
      </AlertDialogTrigger>
      <AlertDialogContent>
        <AlertDialogHeader>
          <AlertDialogTitle>
            Cancel this simulated reservation?
          </AlertDialogTitle>
          <AlertDialogDescription>
            This releases the inventory and calculates any simulated refund
            under the booked policy. No real payment is processed.
          </AlertDialogDescription>
        </AlertDialogHeader>
        <AlertDialogFooter>
          <AlertDialogCancel>Keep reservation</AlertDialogCancel>
          <AlertDialogAction variant="destructive" onClick={onConfirm}>
            Cancel reservation
          </AlertDialogAction>
        </AlertDialogFooter>
      </AlertDialogContent>
    </AlertDialog>
  );
}
