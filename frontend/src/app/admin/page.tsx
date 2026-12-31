"use client";
import { useEffect, useState } from "react";
import Link from "next/link";
import {
  ArrowLeft,
  Calendar,
  CheckCircle,
  Settings,
  ShieldCheck,
} from "lucide-react";
import { StaffHeader } from "@/components/staff-header";
import { ThemeToggle } from "@/components/admin-theme";
import {
  MaintenanceEditor,
  CreatePool,
  CreateRatePlan,
} from "@/components/admin/inventory-setup";
import { MerchantPricing } from "@/components/merchant-pricing";
import {
  ReservationSchedule,
  ReservationDetails,
} from "@/components/reservation-schedule";
import {
  ListingWizard,
  ListingDetails,
  NewPolicy,
  ListingReadiness,
} from "@/components/listing-setup";
import { Choice } from "@/components/ui/fields";
import {
  AlertDialog,
  AlertDialogTrigger,
  AlertDialogContent,
  AlertDialogTitle,
  AlertDialogDescription,
  AlertDialogCancel,
  AlertDialogAction,
} from "@/components/ui/alert-dialog";
import { Alert, AlertDescription } from "@/components/ui/alert";
import { Label } from "@/components/ui/label";
import { Button } from "@/components/ui/button";
import { Card } from "@/components/ui/card";
import { Tabs, TabsList, TabsTrigger, TabsContent } from "@/components/ui/tabs";
import {
  Table,
  TableHeader,
  TableBody,
  TableRow,
  TableHead,
  TableCell,
} from "@/components/ui/table";
import { Badge } from "@/components/ui/badge";
import { CancelConfirmation } from "@/components/cancellation-terms";
import {
  api,
  money,
  type Overview,
  type Session,
  type Pool,
  type Room,
  type Cancellation,
} from "@/lib/api";
import { PoolCard } from "@/components/admin/pool-card";
import { RoomEditor } from "@/components/admin/room-editor";
import { PlanEditor } from "@/components/admin/plan-editor";
import { PolicyEditor } from "@/components/admin/policy-editor";
import { UserEditor } from "@/components/admin/user-editor";
type Tab =
  | "Accommodations"
  | "Inventory"
  | "Rates"
  | "Policies"
  | "Reservations"
  | "Users";
export default function Admin() {
  const [session, setSession] = useState<Session | null>(null),
    [overview, setOverview] = useState<Overview | null>(null),
    [tab, setTab] = useState<Tab>("Accommodations"),
    [selected, setSelected] = useState<string | null>(null),
    [identity, setIdentity] = useState("manager@alder.example"),
    [err, setErr] = useState(""),
    [msg, setMsg] = useState(""),
    [busy, setBusy] = useState(false),
    [refreshing, setRefreshing] = useState(false);
  function enter(s: Session) {
    const active = s.properties.find(
      (p) => window.location.pathname === "/admin/properties/" + p.slug,
    );
    if (!active) {
      if (s.properties.length) {
        window.location.replace("/admin/properties/" + s.properties[0].slug);
        return;
      }
      setErr("This account has no assigned properties.");
      return;
    }
    setSession(s);
    refresh(s);
  }
  async function refresh(s = session) {
    if (!s) {
      return;
    }
    setRefreshing(true);
    try {
      setOverview(await api<Overview>("/admin/overview", { token: s.token }));
      setErr("");
    } catch (e) {
      setErr((e as Error).message);
    } finally {
      setRefreshing(false);
    }
  }
  useEffect(() => {
    const token = sessionStorage.getItem("stayengine-staff");
    if (token) {
      api<Omit<Session, "token">>("/admin/me", { token })
        .then((r) => {
          const s = { ...r, token };
          enter(s);
        })
        .catch(() => {
          sessionStorage.removeItem("stayengine-staff");
        });
    }
  }, []);
  async function login() {
    setBusy(true);
    setErr("");
    try {
      const s = await api<Session>("/demo-session", {
        method: "POST",
        body: { email: identity },
      });
      sessionStorage.setItem("stayengine-staff", s.token);
      enter(s);
    } catch (e) {
      setErr((e as Error).message);
    } finally {
      setBusy(false);
    }
  }
  async function action(path: string, body: unknown, method = "PATCH") {
    if (!session) {
      return;
    }
    setBusy(true);
    setErr("");
    setMsg("");
    try {
      await api(path, { method, body, token: session.token });
      setMsg("Saved successfully.");
      await refresh();
    } catch (e) {
      setErr((e as Error).message);
    } finally {
      setBusy(false);
    }
  }
  const can = (permission: string) => session?.permissions.includes(permission);
  const logout = async () => {
    if (session) {
      await api("/admin/logout", {
        method: "POST",
        token: session.token,
      }).catch(() => {});
    }
    sessionStorage.removeItem("stayengine-staff");
    setSession(null);
    setOverview(null);
    setTab("Accommodations");
    setSelected(null);
    setMsg("");
    setErr("");
  };
  if (!session) {
    return (
      <main className="min-h-screen grid place-items-center p-5 relative">
        <div className="absolute top-4 right-5">
          <ThemeToggle />
        </div>
        <div className="panel max-w-md w-full p-8">
          <Link href="/" className="flex gap-2 items-center text-sm mb-6">
            <ArrowLeft size={16} /> Return to Alder &amp; Tide
          </Link>
          <div className="eyebrow">Short Stays · Staff portal</div>
          <h1 className="serif text-4xl mt-3">Welcome, staff.</h1>
          <p className="text-sm mt-3 text-muted-foreground">
            Select a fictional account to explore real API-level access control.
          </p>
          <Label className="field-label mt-6" htmlFor="role">
            Demo identity
          </Label>
          <Choice id="role" value={identity} onValueChange={setIdentity}>
            <option value="manager@alder.example">
              Alder &amp; Tide · Manager
            </option>
            <option value="manager@juniper.example">
              Juniper House · Rowan Vale (Manager)
            </option>
            <option value="receptionist@alder.example">
              Alder &amp; Tide · Receptionist
            </option>
            <option value="administrator@alder.example">
              Alder &amp; Tide · Administrator
            </option>
            <option value="master@alder.example">
              Morgan Reed · Super-admin
            </option>
          </Choice>
          {err && (
            <p role="alert" className="text-sm status-error-text mt-2">
              {err}
            </p>
          )}
          <Button className="w-full mt-4" disabled={busy} onClick={login}>
            Sign in as demo user
          </Button>
          <div className="domain-note mt-4">
            Local demonstration credentials. No real guest or payment
            information.
          </div>
        </div>
      </main>
    );
  }
  const slug = window.location.pathname.split("/")[3];
  return (
    <div className="min-h-screen">
      <StaffHeader
        slug={slug}
        session={session}
        onRefresh={() => refresh()}
        onLogout={logout}
        refreshing={refreshing}
      />
      <main className="shell py-7">
        <div className="flex justify-between items-center mb-5">
          <div>
            <div className="eyebrow text-muted-foreground">
              Property operations
            </div>
            <h2 className="serif text-4xl mt-2">Booking desk.</h2>
            {session.properties.length > 1 && (
              <nav className="mt-3 flex gap-4">
                {session.properties.map((p) => (
                  <a
                    key={p.slug}
                    className={p.slug === slug ? "font-bold" : "underline"}
                    href={"/admin/properties/" + p.slug}
                  >
                    {p.name}
                  </a>
                ))}
              </nav>
            )}
          </div>
        </div>
        {err && (
          <Alert variant="destructive" className="my-3">
            <AlertDescription>{err}</AlertDescription>
          </Alert>
        )}
        {msg && (
          <Alert className="my-3 status-success">
            <CheckCircle className="size-4" />
            <AlertDescription className="status-success-text">
              {msg}
            </AlertDescription>
          </Alert>
        )}
        <Tabs value={tab} onValueChange={(v) => setTab(v as Tab)}>
          <TabsList className="flex h-auto flex-wrap justify-start mb-4">
            {(
              [
                "Accommodations",
                "Inventory",
                "Rates",
                "Policies",
                "Reservations",
                ...(can("configuration.manage") ? ["Users"] : []),
              ] as Tab[]
            ).map((t) => (
              <TabsTrigger key={t} value={t}>
                {t}
              </TabsTrigger>
            ))}
          </TabsList>
          <TabsContent value={tab}>
            {overview && (
              <>
                {tab === "Inventory" && (
                  <div className="space-y-4">
                    <h3 className="section-title">
                      <Calendar className="inline mr-2" size={20} /> Shared
                      inventory · 14 nights
                    </h3>
                    {overview.pools.map((p) => (
                      <PoolCard
                        key={p.id}
                        p={p}
                        editable={!!can("inventory.manage")}
                        removable={
                          !overview.rooms.some(
                            (r) => r.resource_pool_id === p.id,
                          ) &&
                          !overview.maintenance.some(
                            (b) => b.resource_pool_id === p.id,
                          )
                        }
                        onDelete={() =>
                          action("/admin/pools/" + p.id, undefined, "DELETE")
                        }
                        onSave={(body) => action("/admin/pools/" + p.id, body)}
                      />
                    ))}
                    {can("inventory.manage") && <CreatePool action={action} />}
                    {can("inventory.manage") && (
                      <MaintenanceEditor
                        pools={overview.pools}
                        blocks={overview.maintenance}
                        action={action}
                      />
                    )}
                    <Card>
                      <h3 className="section-title mb-3">
                        Sellable accommodations
                      </h3>
                      <div className="overflow-x-auto">
                        <Table className="admin-table">
                          <TableHeader>
                            <TableRow>
                              <TableHead>Room type</TableHead>
                              <TableHead>Pool</TableHead>
                              <TableHead>Capacity tokens</TableHead>
                              <TableHead>Base price</TableHead>
                            </TableRow>
                          </TableHeader>
                          <TableBody>
                            {overview.rooms.map((r) => (
                              <TableRow key={r.id}>
                                <TableCell>{r.name}</TableCell>
                                <TableCell>
                                  {
                                    overview.pools.find(
                                      (p) => p.id === r.resource_pool_id,
                                    )?.name
                                  }
                                </TableCell>
                                <TableCell>{r.tokens_required}</TableCell>
                                <TableCell>
                                  {money(r.base_nightly_cents)}
                                </TableCell>
                              </TableRow>
                            ))}
                          </TableBody>
                        </Table>
                      </div>
                      <p className="domain-note mt-3">
                        One suite consumes one token. The entire wing consumes
                        two tokens in the same pool.
                      </p>
                    </Card>
                  </div>
                )}
                {tab === "Accommodations" && (
                  <div className="space-y-4">
                    <div className="flex flex-wrap justify-between items-center gap-3">
                      <div>
                        <h3 className="section-title">
                          Accommodation catalogue
                        </h3>
                        <p className="domain-note">
                          Create and maintain sellable offerings independently
                          of physical inventory.
                        </p>
                      </div>
                      {can("rates.manage") && (
                        <ListingWizard
                          overview={overview}
                          token={session.token}
                          onCreated={async (id) => {
                            await refresh();
                            setSelected(id);
                            setMsg(
                              "Draft created. Complete configuration before publishing.",
                            );
                          }}
                        />
                      )}
                    </div>
                    <div className="grid md:grid-cols-3 gap-3">
                      {overview.rooms.map((r) => (
                        <Card
                          key={r.id}
                          className={
                            "p-4 cursor-pointer " +
                            (selected === r.id ? "ring-2 ring-primary" : "")
                          }
                        >
                          <div className="flex justify-between gap-2">
                            <h4 className="font-semibold">{r.name}</h4>
                            <Badge
                              variant={r.published ? "default" : "outline"}
                            >
                              {r.published ? "Published" : "Draft"}
                            </Badge>
                          </div>
                          <p className="text-sm text-muted-foreground">
                            {r.description}
                          </p>
                          <p className="domain-note">
                            {
                              overview.pools.find(
                                (p) => p.id === r.resource_pool_id,
                              )?.name
                            }{" "}
                            · {r.tokens_required} token(s)
                          </p>
                          <Button
                            variant="outline"
                            size="sm"
                            onClick={() => setSelected(r.id)}
                          >
                            Manage accommodation
                          </Button>
                        </Card>
                      ))}
                    </div>
                    {overview.rooms
                      .filter((r) => r.id === selected)
                      .map((r) => (
                        <div key={r.id} className="space-y-4">
                          <div className="flex flex-wrap justify-between items-center gap-3">
                            <h3 className="serif text-3xl">{r.name}</h3>
                            <div className="flex gap-2">
                              <Button
                                variant="outline"
                                onClick={() => setTab("Rates")}
                              >
                                Rate plans
                              </Button>
                              {!!r.published && (
                                <Button asChild variant="outline">
                                  <Link
                                    href={
                                      "/properties/" +
                                      slug +
                                      "?room=" +
                                      r.id +
                                      "#book"
                                    }
                                  >
                                    View storefront
                                  </Link>
                                </Button>
                              )}
                              {can("rates.manage") && !r.published && (
                                <AlertDialog>
                                  <AlertDialogTrigger asChild>
                                    <Button
                                      size="sm"
                                      variant="outline"
                                      disabled={busy}
                                    >
                                      Delete unused draft
                                    </Button>
                                  </AlertDialogTrigger>
                                  <AlertDialogContent>
                                    <AlertDialogTitle>
                                      Delete this draft?
                                    </AlertDialogTitle>
                                    <AlertDialogDescription>
                                      Only unpublished listings with no
                                      reservation history can be deleted. The
                                      shared inventory pool will remain.
                                    </AlertDialogDescription>
                                    <div className="flex justify-end gap-2">
                                      <AlertDialogCancel>
                                        Keep draft
                                      </AlertDialogCancel>
                                      <AlertDialogAction
                                        onClick={() =>
                                          action(
                                            "/admin/rooms/" + r.id,
                                            undefined,
                                            "DELETE",
                                          )
                                        }
                                      >
                                        Delete draft
                                      </AlertDialogAction>
                                    </div>
                                  </AlertDialogContent>
                                </AlertDialog>
                              )}
                              {can("rates.manage") && (
                                <Button
                                  variant={r.published ? "outline" : "default"}
                                  onClick={() =>
                                    action(
                                      "/admin/rooms/" + r.id + "/publication",
                                      { published: !r.published },
                                    )
                                  }
                                >
                                  {r.published
                                    ? "Unpublish listing"
                                    : "Publish listing"}
                                </Button>
                              )}
                            </div>
                          </div>
                          <ListingReadiness room={r} overview={overview} />
                          {can("rates.manage") && (
                            <>
                              <ListingDetails
                                room={r}
                                overview={overview}
                                action={action}
                              />
                              {r.pricing_config.base_rates === null && (
                                <RoomEditor
                                  room={r}
                                  policies={overview.policies}
                                  editable={true}
                                  onSave={(body) =>
                                    action("/admin/rooms/" + r.id, body)
                                  }
                                />
                              )}
                              <MerchantPricing
                                key={r.id}
                                room={r}
                                policies={overview.policies}
                                token={session.token}
                                save={(body) =>
                                  action(
                                    "/admin/rooms/" + r.id + "/pricing",
                                    body,
                                  )
                                }
                              />
                            </>
                          )}
                        </div>
                      ))}
                  </div>
                )}
                {tab === "Rates" && (
                  <div className="space-y-4">
                    <h3 className="section-title">Rate plan maintenance</h3>
                    <p className="domain-note">
                      Select a listing to maintain its rates. Deactivating a
                      plan keeps existing booking contracts intact.
                    </p>
                    <Choice
                      aria-label="Filter rate plans"
                      value={selected ?? ""}
                      onValueChange={(n) => setSelected(n || null)}
                    >
                      <option value="">All accommodations</option>
                      {overview.rooms.map((r) => (
                        <option key={r.id} value={r.id}>
                          {r.name}
                        </option>
                      ))}
                    </Choice>
                    {can("rates.manage") && (
                      <CreateRatePlan
                        key={selected ?? 0}
                        rooms={
                          selected
                            ? overview.rooms.filter((r) => r.id === selected)
                            : overview.rooms
                        }
                        policies={overview.policies}
                        action={action}
                      />
                    )}
                    <div className="grid md:grid-cols-2 gap-4">
                      {overview.rate_plans
                        .filter((p) => !selected || p.room_type_id === selected)
                        .map((p) => (
                          <PlanEditor
                            key={p.id}
                            plan={p}
                            room={
                              overview.rooms.find(
                                (r) => r.id === p.room_type_id,
                              )?.name || ""
                            }
                            policies={overview.policies}
                            editable={!!can("rates.manage")}
                            onSave={(body) =>
                              action("/admin/rate-plans/" + p.id, body)
                            }
                          />
                        ))}
                    </div>
                  </div>
                )}
                {tab === "Policies" && (
                  <div className="space-y-4">
                    <h3 className="section-title">
                      <ShieldCheck size={20} className="inline mr-2" />{" "}
                      Cancellation policy catalogue
                    </h3>
                    <p className="domain-note">
                      Stable policy IDs point to append-only revisions. Changing
                      a policy cannot change an existing booking contract.
                    </p>
                    {can("policies.manage") && <NewPolicy action={action} />}
                    {overview.policies.map((p) => (
                      <PolicyEditor
                        key={p.id + ":" + p.active_revision_id}
                        p={p}
                        editable={!!can("policies.manage")}
                        token={session.token}
                        onSave={(body) =>
                          action("/admin/policies/" + p.id, body)
                        }
                      />
                    ))}
                  </div>
                )}
                {tab === "Reservations" && (
                  <div className="space-y-4">
                    <ReservationSchedule
                      overview={overview}
                      token={session.token}
                    />
                    <Card>
                      <h3 className="section-title mb-3">
                        Reservation history
                      </h3>
                      <div className="overflow-x-auto">
                        <Table className="admin-table">
                          <TableHeader>
                            <TableRow>
                              <TableHead>Reference</TableHead>
                              <TableHead>Accommodation / dates</TableHead>
                              <TableHead>Status</TableHead>
                              <TableHead>Total</TableHead>
                              <TableHead>Revision</TableHead>
                              <TableHead>Refund</TableHead>
                              <TableHead />
                            </TableRow>
                          </TableHeader>
                          <TableBody>
                            {overview.reservations.map((r) => (
                              <TableRow key={r.id}>
                                <TableCell className="font-mono">
                                  {r.reference}
                                </TableCell>
                                <TableCell>
                                  {r.room}
                                  <div className="domain-note">
                                    {r.check_in} – {r.check_out}
                                  </div>
                                </TableCell>
                                <TableCell>
                                  <Badge
                                    variant="outline"
                                    className={"pill " + r.status}
                                  >
                                    {r.status}
                                  </Badge>
                                </TableCell>
                                <TableCell>{money(r.total_cents)}</TableCell>
                                <TableCell>#{r.policy_revision_id}</TableCell>
                                <TableCell>
                                  {r.refund_cents === null
                                    ? "—"
                                    : money(r.refund_cents)}
                                </TableCell>
                                <TableCell>
                                  <ReservationDetails r={r} />
                                  {can("reservations.cancel") &&
                                    ["held", "confirmed"].includes(
                                      r.status,
                                    ) && (
                                      <CancelConfirmation
                                        small
                                        label="Cancel"
                                        disabled={busy}
                                        onConfirm={() =>
                                          action(
                                            "/admin/reservations/" +
                                              r.id +
                                              "/cancel",
                                            {},
                                            "POST",
                                          )
                                        }
                                      />
                                    )}
                                </TableCell>
                              </TableRow>
                            ))}
                          </TableBody>
                        </Table>
                        {!overview.reservations.length && (
                          <p className="text-sm py-8 text-center text-muted-foreground">
                            No reservations yet. Make a simulated booking on the
                            guest site.
                          </p>
                        )}
                      </div>
                    </Card>
                  </div>
                )}
                {tab === "Users" && can("configuration.manage") && (
                  <UserEditor
                    master={session.manage_master}
                    token={session.token}
                    action={action}
                  />
                )}
              </>
            )}
          </TabsContent>
        </Tabs>
        <footer className="domain-note mt-8 flex gap-1 items-center">
          <Settings size={13} /> Local fictional fixtures only. Refresh to see
          guest actions from other browser sessions.
        </footer>
      </main>
    </div>
  );
}
