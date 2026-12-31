import type { Reservation } from "@/lib/api";
// These are guest capability tokens: keep them in this browser tab, never in URLs.
const slug = () =>
  typeof window === "undefined"
    ? "alder-and-tide"
    : window.location.pathname.split("/")[2] || "alder-and-tide";
const prefix = () => (slug() === "alder-and-tide" ? "alder" : slug());
const activeKey = () => prefix() + "-hold",
  lastKey = () => prefix() + "-last-order";
const receiptKey = (reference: string) => prefix() + "-order:" + reference;
export const activeHold = () => sessionStorage.getItem(activeKey());
export const setActiveHold = (token: string) =>
  sessionStorage.setItem(activeKey(), token);
export function clearActiveHold(token: string) {
  if (activeHold() === token) {
    sessionStorage.removeItem(activeKey());
  }
}
export function rememberOrder(reservation: Reservation, token: string) {
  if (reservation.status !== "confirmed" && !reservation.confirmed_at) {
    return;
  }
  sessionStorage.setItem(receiptKey(reservation.reference), token);
  if (reservation.status === "confirmed" || !latestOrder()) {
    sessionStorage.setItem(lastKey(), reservation.reference);
  }
  clearActiveHold(token);
}
export const latestOrder = () => sessionStorage.getItem(lastKey());
export const receiptToken = (reference: string) =>
  sessionStorage.getItem(receiptKey(reference));
export const confirmationHref = (reference: string) =>
  "/properties/" +
  slug() +
  "/order-confirmation?ref=" +
  encodeURIComponent(reference);
export const productHref = (roomId?: string) =>
  "/properties/" + slug() + (roomId ? "?room=" + roomId : "") + "#book";
