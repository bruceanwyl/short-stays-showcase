const accounts = new Set([
  "manager@alder.example", "administrator@alder.example",
  "receptionist@alder.example", "manager@juniper.example", "master@alder.example",
]);

export async function POST(request: Request) {
  const { email } = (await request.json().catch(() => null)) ?? {};
  const password = process.env.SHOWCASE_LOGIN;
  if (!accounts.has(email) || !password || !process.env.BACKEND_URL) {
    return Response.json({ message: "Unknown demo account" }, { status: 403 });
  }
  const reply = await fetch(process.env.BACKEND_URL + "/api/login", {
    method: "POST",
    headers: { "Content-Type": "application/json", Accept: "application/json" },
    body: JSON.stringify({ email, password }),
    redirect: "error",
    cache: "no-store",
  });
  return Response.json(await reply.json(), {
    status: reply.status,
    headers: { "Cache-Control": "no-store" },
  });
}
