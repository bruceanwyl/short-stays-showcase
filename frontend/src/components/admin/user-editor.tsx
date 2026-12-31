"use client";
import { useEffect, useState } from "react";
import { StaffAvatar } from "@/components/staff-header";
import { Choice } from "@/components/ui/fields";
import { Card } from "@/components/ui/card";
import { api } from "@/lib/api";
export function UserEditor({
  master,
  token,
  action,
}: {
  master: boolean;
  token: string;
  action: (path: string, body: unknown) => Promise<void>;
}) {
  const [users, setUsers] = useState<
    { id: string; name: string; email: string; roles: string[] }[]
  >([]);
  const load = () =>
    api<typeof users>("/admin/users", { token })
      .then(setUsers)
      .catch(() => {});
  useEffect(() => {
    load();
  }, [token]);
  return (
    <Card>
      <h3 className="section-title mb-3">Fictional staff permissions</h3>
      {users.map((u) => (
        <div
          key={u.id}
          className="flex flex-wrap gap-3 items-center justify-between border-b border-border py-3"
        >
          <div className="flex items-center gap-3">
            <StaffAvatar name={u.name} className="size-10" />
            <div>
              {u.name}
              <div className="domain-note">{u.email}</div>
            </div>
          </div>
          <Choice
            className="max-w-48"
            value={u.roles[0]}
            onValueChange={async (value) => {
              await action("/admin/users/" + u.id, { role: value });
              load();
            }}
          >
            <option>administrator</option>
            <option>manager</option>
            <option>receptionist</option>
            {master && <option>super-admin</option>}
          </Choice>
        </div>
      ))}
    </Card>
  );
}
