export type BaseRate = {
  start_date: string;
  nightly_cents: number;
  extra_guest_cents: number;
  included_guests: number;
  min_stay: number;
  max_stay: number;
};
export type Adjustment = {
  closed_to_arrival?: boolean;
  closed_to_departure?: boolean;
  days: number[];
  type: string;
  value: number;
  extra_type: string;
  extra_value: number;
  min_stay?: number | null;
  max_stay?: number | null;
  policy_id?: string | null;
  name?: string;
  start?: string;
  end?: string;
};
export type Addon = {
  id: string;
  name: string;
  type: string;
  value: number;
  mandatory: boolean;
  pay_at_property: boolean;
};
export type SleepingSpace = {
  name: string;
  beds: { type: string; quantity: number }[];
};
export type GuestRules = {
  basis: "per_room" | "per_guest";
  included_guests: number;
  max_guests: number | null;
  addons: Addon[];
  check_in_time: string;
  check_out_time: string;
  sleeping_spaces: SleepingSpace[];
  amenities: string[];
};
export type PricingConfig = GuestRules & {
  extra_guest_cents: number;
  deposit_mode: string;
  deposit_cents: number;
  cutoff: string;
  check_in_time: string;
  dow: Adjustment[];
  seasons: Adjustment[];
  overrides: {
    date: string;
    cents: number;
    closed_to_arrival?: boolean;
    closed_to_departure?: boolean;
  }[];
  redact_address: boolean;
  max_advance_booking_days: number;
  bookable_until_date: string | null;
  base_rates: BaseRate[] | null;
  address: string;
  locality: string;
};
export type Location = {
  is_redacted: boolean;
  street_address: string | null;
  locality: string;
  map_display_mode: string;
  redacted_text: string | null;
};
export type Charges = {
  lines: { name: string; cents: number; pay_at_property: boolean }[];
  checkout: number;
  property: number;
  deposit: number;
  offline_deposit: number;
};
export type Maintenance = {
  id: string;
  resource_pool_id: string;
  start_date: string;
  end_date: string;
  tokens: number;
  reason: string;
};
export type Room = {
  id: string;
  name: string;
  slug: string;
  description: string;
  tokens_required: number;
  base_nightly_cents: number;
  min_stay: number;
  max_stay: number;
  resource_pool_id: string;
  cancellation_policy_id: string;
  published: boolean;
  pricing_config: PricingConfig;
  guest_rules?: GuestRules;
  location?: Location;
};
export type Tier = {
  days: number;
  refund_bps: number;
  cutoff_at: string;
  cutoff_local: string;
  display_cutoff_at: string;
  display_cutoff_local: string;
  tone: "full_refund" | "partial_refund" | "non_refundable";
  status?: "Active" | "Missed" | "Future";
};
export type Rules = {
  tiers: { days: number; refund_bps: number }[];
  grace_hours: number;
  grace_threshold_hours: number;
};
export type Cancellation = {
  refund_bps: number;
  tier: Tier;
  display_tier: Tier;
  grace_eligible: boolean;
  grace_visible: boolean;
  grace_active: boolean;
  grace_hours: number;
  grace_threshold_hours: number;
  grace_ends_at: string | null;
  grace_ends_local: string | null;
  timezone: string;
  check_in_at: string;
  check_in_local: string;
  evaluated_at: string;
  urgency: "none" | "standard" | "warning" | "critical";
  seconds_until_cutoff: number;
  display_advanced?: boolean;
  timeline: Tier[];
};
export type Offer = {
  id: string;
  name: string;
  total_cents: number;
  stay_cents: number;
  extra_guest_cents: number;
  charges: Charges;
  subtotal_cents: number;
  discount_cents: number;
  revision_id: string;
  policy_name: string;
  rules: Rules;
  cancellation: Cancellation;
};
export type Day = {
  night: string;
  capacity: number;
  held: number;
  confirmed: number;
  blocked: number;
  available: number;
};
export type Quote = {
  room_id: string;
  check_in: string;
  check_out: string;
  nights: number;
  min_stay: number;
  max_stay: number;
  available: number;
  guests: number;
  pricing_basis: string;
  included_guests: number;
  included_guests_max: number;
  offers: Offer[];
  server_now: string;
  capacity: Day[];
};
export type Reservation = {
  id: string;
  room_type_id: string;
  reference: string;
  status: "held" | "expired" | "confirmed" | "cancelled";
  check_in: string;
  check_out: string;
  total_cents: number;
  stay_cents: number;
  guests: number;
  confirmed_address: string | null;
  charges: Charges | null;
  room: string;
  rate_plan: string;
  policy: string;
  policy_revision_id: string;
  expires_at: string;
  server_now: string;
  confirmed_at: string | null;
  refund_cents: number | null;
  preview_refund_cents: number;
  cancellation: Cancellation;
  guest_token?: string;
};
export type Session = {
  properties: { slug: string; name: string; description: string }[];
  manage_master: boolean;
  email: string;
  token: string;
  name: string;
  roles: string[];
  permissions: string[];
};
export type Pool = {
  id: string;
  name: string;
  capacity: number;
  calendar: Day[];
};
export type Policy = {
  id: string;
  name: string;
  active_revision_id: string;
  rules: Rules;
  revisions: number;
};
export type Plan = {
  id: string;
  active: boolean;
  room_type_id: string;
  name: string;
  discount_basis_points: number;
  minimum_nights: number;
  minimum_lead_days: number;
  adjustment_type: string;
  adjustment_value: number | null;
  cancellation_policy_id: string | null;
};
export type Overview = {
  pools: Pool[];
  maintenance: Maintenance[];
  rooms: Room[];
  rate_plans: Plan[];
  policies: Policy[];
  reservations: Reservation[];
};
export class ApiError extends Error {
  constructor(
    message: string,
    public status: number,
  ) {
    super(message);
    this.name = "ApiError";
  }
}
export async function api<T>(
  path: string,
  options: {
    method?: string;
    body?: unknown;
    token?: string;
    signal?: AbortSignal;
  } = {},
): Promise<T> {
  if (!["/demo-session", "/admin/me", "/admin/logout"].includes(path)) {
    const slug = window.location.pathname.match(/\/properties\/([^/]+)/)?.[1];
    if (!slug) {
      throw new Error("Select a property first.");
    }
    path = path.startsWith("/admin/")
      ? "/admin/properties/" + slug + path.slice(6)
      : "/properties/" + slug + path;
  }
  const res = await fetch("/api" + path, {
    method: options.method || "GET",
    headers: {
      Accept: "application/json",
      ...(options.body !== undefined
        ? { "Content-Type": "application/json" }
        : {}),
      ...(options.token ? { Authorization: "Bearer " + options.token } : {}),
    },
    body: options.body !== undefined ? JSON.stringify(options.body) : undefined,
    signal: options.signal,
    cache: "no-store",
  });
  if (res.status === 204) {
    return undefined as T;
  }
  const data = await res
    .json()
    .catch(() => ({ message: "The booking service is unavailable." }));
  if (!res.ok) {
    throw new ApiError(data.message || "Something went wrong.", res.status);
  }
  return data;
}
export const money = (cents: number) =>
  new Intl.NumberFormat("en-US", {
    style: "currency",
    currency: "USD",
    maximumFractionDigits: 2,
  }).format(cents / 100);
export const day = (delta: number) => {
  const parts = new Intl.DateTimeFormat("en-CA", {
    timeZone: "Asia/Bangkok",
    year: "numeric",
    month: "2-digit",
    day: "2-digit",
  }).formatToParts(new Date());
  const part = (type: string) =>
    Number(parts.find((p) => p.type === type)?.value);
  const d = new Date(
    Date.UTC(part("year"), part("month") - 1, part("day") + delta),
  );
  return d.toISOString().slice(0, 10);
};

export type CalendarDay = {
  date: string;
  closed_to_arrival: boolean;
  closed_to_departure: boolean;
  included_guests: number;
  price_cents: number | null;
  available_units: number;
  capacity_units: number;
  capacity_tokens: number;
  held_tokens: number;
  confirmed_tokens: number;
  blocked_tokens: number;
  min_stay: number;
  max_stay: number;
  state: "past" | "outside" | "unavailable" | "available";
  night_available: boolean;
  can_check_in: boolean;
  can_check_out: boolean;
};
export type CalendarResponse = {
  room_id: string;
  currency: string;
  timezone: string;
  today: string;
  max_check_in: string;
  max_check_out: string;
  server_now: string;
  days: CalendarDay[];
};
