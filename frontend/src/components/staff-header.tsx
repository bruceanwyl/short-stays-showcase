"use client";
import Link from "next/link";
import {
  ArrowUpRight,
  Building2,
  CircleUserRound,
  Settings2,
  Bell,
  LogOut,
  RefreshCw,
  ChevronDown,
} from "lucide-react";
import { Avatar, AvatarFallback } from "@/components/ui/avatar";
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuLabel,
  DropdownMenuSeparator,
  DropdownMenuTrigger,
} from "@/components/ui/dropdown-menu";
import { Button } from "@/components/ui/button";
import { ThemeToggle } from "@/components/admin-theme";
import type { Session } from "@/lib/api";
const roleNames: Record<string, string> = {
  manager: "Property manager",
  receptionist: "Receptionist",
  administrator: "Administrator",
};
export function StaffAvatar({
  name,
  className = "",
}: {
  name: string;
  className?: string;
}) {
  const initials =
    name
      .trim()
      .split(/\s+/)
      .slice(0, 2)
      .map((word) => word[0]?.toUpperCase())
      .join("") || "S";
  return (
    <Avatar className={"ring-1 ring-border bg-muted " + className}>
      <AvatarFallback className="bg-secondary text-secondary-foreground font-semibold">
        {initials}
      </AvatarFallback>
    </Avatar>
  );
}
export function StaffHeader({
  slug,
  session,
  onRefresh,
  onLogout,
  refreshing,
}: {
  slug: string;
  session: Session;
  onRefresh: () => void;
  onLogout: () => void;
  refreshing: boolean;
}) {
  const role = session.roles.map((r) => roleNames[r] ?? r).join(", ");
  return (
    <header className="border-b border-border bg-card">
      <div className="shell flex min-h-[84px] flex-wrap items-center justify-between gap-3 py-3">
        <div className="flex items-center gap-3">
          <span className="grid size-10 place-items-center rounded-xl bg-primary text-primary-foreground">
            <Building2 size={20} aria-hidden />
          </span>
          <div>
            <h1 className="serif text-2xl leading-tight">Short Stays</h1>
            <p className="text-xs text-muted-foreground mt-0.5">
              {session.properties.find((p) => p.slug === slug)?.name} · Admin
            </p>
          </div>
        </div>
        <div className="flex items-center gap-1 sm:gap-3">
          <Button
            variant="ghost"
            asChild
            size="sm"
            className="hidden sm:inline-flex"
          >
            <Link href={"/properties/" + slug}>
              Guest site <ArrowUpRight size={15} />
            </Link>
          </Button>
          <Button
            type="button"
            variant="ghost"
            size="icon"
            aria-label="Refresh admin data"
            title="Refresh admin data without leaving this page"
            disabled={refreshing}
            onClick={onRefresh}
            className="rounded-full"
          >
            <RefreshCw className={refreshing ? "animate-spin" : ""} size={18} />
          </Button>
          <ThemeToggle />
          <span className="h-9 w-px bg-border mx-1" aria-hidden />
          <DropdownMenu>
            <DropdownMenuTrigger asChild>
              <Button
                variant="ghost"
                className="h-auto gap-1.5 py-1.5 px-2 rounded-xl"
                aria-label={"Account menu, " + session.name}
              >
                <div className="flex flex-col items-center gap-1">
                  <StaffAvatar name={session.name} className="size-10" />
                  <span className="text-[11px] leading-none font-medium">
                    {session.name}
                  </span>
                </div>
                <ChevronDown size={13} className="text-muted-foreground" />
              </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end" sideOffset={8} className="w-60">
              <DropdownMenuLabel>
                <div className="flex gap-3 items-center">
                  <StaffAvatar name={session.name} className="size-10" />
                  <div className="min-w-0">
                    <strong className="block text-sm truncate">
                      {session.name}
                    </strong>
                    <span className="text-xs text-muted-foreground block font-normal">
                      {role}
                    </span>
                  </div>
                </div>
              </DropdownMenuLabel>
              <DropdownMenuSeparator />
              <DropdownMenuItem disabled>
                <CircleUserRound /> My profile
              </DropdownMenuItem>
              <DropdownMenuItem disabled>
                <Settings2 /> Account settings
              </DropdownMenuItem>
              <DropdownMenuItem disabled>
                <Bell /> Notifications
              </DropdownMenuItem>
              <DropdownMenuSeparator />
              <DropdownMenuItem asChild>
                <Link href={"/properties/" + slug}>
                  <ArrowUpRight /> Guest site
                </Link>
              </DropdownMenuItem>
              <DropdownMenuItem onSelect={onRefresh} disabled={refreshing}>
                <RefreshCw /> Refresh data
              </DropdownMenuItem>
              <DropdownMenuSeparator />
              <DropdownMenuItem onSelect={onLogout}>
                <LogOut /> Sign out
              </DropdownMenuItem>
            </DropdownMenuContent>
          </DropdownMenu>
        </div>
      </div>
    </header>
  );
}
