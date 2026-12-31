import test from "node:test";
import assert from "node:assert/strict";
import {
  activeHold,
  setActiveHold,
  clearActiveHold,
  rememberOrder,
  latestOrder,
  receiptToken,
  confirmationHref,
  productHref,
} from "../src/lib/reservation-session.ts";

test("confirmation archives its receipt and releases only the matching active key", () => {
  const data = new Map();
  Object.defineProperty(globalThis, "sessionStorage", {
    configurable: true,
    value: {
      getItem: (key) => data.get(key) ?? null,
      setItem: (key, value) => data.set(key, value),
      removeItem: (key) => data.delete(key),
    },
  });
  const first = {
    reference: "AT-FIRST",
    status: "confirmed",
    confirmed_at: "2026-12-29",
  };
  const second = {
    reference: "AT-SECOND",
    status: "confirmed",
    confirmed_at: "2026-12-29",
  };
  setActiveHold("first-token");
  rememberOrder(first, "first-token");
  assert.equal(activeHold(), null);
  assert.equal(receiptToken(first.reference), "first-token");
  assert.equal(latestOrder(), first.reference);
  setActiveHold("second-token");
  clearActiveHold("first-token");
  assert.equal(activeHold(), "second-token");
  assert.equal(receiptToken(first.reference), "first-token");
  rememberOrder(
    { reference: "AT-HELD", status: "held", confirmed_at: null },
    "second-token",
  );
  assert.equal(activeHold(), "second-token");
  assert.equal(receiptToken("AT-HELD"), null);
  rememberOrder(second, "second-token");
  assert.equal(activeHold(), null);
  assert.equal(latestOrder(), second.reference);
  assert.equal(receiptToken(first.reference), "first-token");
  assert.equal(receiptToken(second.reference), "second-token");
  rememberOrder({ ...first, status: "cancelled" }, "first-token");
  assert.equal(latestOrder(), second.reference);
  assert.equal(receiptToken(first.reference), "first-token");
  assert.equal(
    confirmationHref(first.reference),
    "/properties/alder-and-tide/order-confirmation?ref=AT-FIRST",
  );
  globalThis.window = { location: { pathname: "/properties/juniper-house" } };
  assert.equal(latestOrder(), null);
  assert.equal(receiptToken(first.reference), null);
  setActiveHold("loft");
  assert.equal(activeHold(), "loft");
  delete globalThis.window;
  assert.equal(activeHold(), null);
  assert.equal(
    productHref("suite"),
    "/properties/alder-and-tide?room=suite#book",
  );
});
