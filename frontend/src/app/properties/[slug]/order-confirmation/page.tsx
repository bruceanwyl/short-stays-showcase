import { notFound } from "next/navigation";
import Link from "next/link";
import { OrderConfirmation } from "@/components/checkout-flow";
export default async function Confirmation({
  params,
}: {
  params: Promise<{ slug: string }>;
}) {
  const { slug } = await params;
  if (!["alder-and-tide", "juniper-house"].includes(slug)) {
    notFound();
  }
  const juniper = slug === "juniper-house";
  const name = juniper ? "Juniper House" : "Alder & Tide";
  return (
    <main className="mx-auto w-full max-w-3xl px-5 py-8 sm:py-10">
      <Link href={"/properties/" + slug} className="text-sm">
        {name} · Guest site
      </Link>
      <h1 className="serif text-4xl my-4">Order confirmation</h1>
      <OrderConfirmation />
    </main>
  );
}
