import { redirect } from "next/navigation";
export default async function Legacy({
  searchParams,
}: {
  searchParams: Promise<Record<string, string>>;
}) {
  const query = new URLSearchParams(await searchParams);
  redirect(
    "/properties/alder-and-tide/order-confirmation" +
      (query.size ? "?" + query : ""),
  );
}
