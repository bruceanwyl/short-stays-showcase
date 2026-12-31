import { notFound } from "next/navigation";
import Link from "next/link";
import {
  ArrowUpRight,
  BedDouble,
  Leaf,
  Wifi,
  Waves,
  MapPin,
} from "lucide-react";
import { BookingWidget } from "@/components/booking-widget";
export default async function Page({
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
    <>
      <header className="border-b border-[#dce2da]">
        <div className="shell h-19 flex items-center justify-between">
          <Link
            href={"/properties/" + slug}
            className="flex items-center gap-3 no-underline"
          >
            <div className="grid place-items-center bg-[#31564a] text-[#f7f3df] rounded-full w-10 h-10">
              <Leaf size={20} />
            </div>
            <div>
              <span className="serif text-2xl">{name}</span>
              <div className="eyebrow text-[9px] text-[#78877d]">
                {juniper ? "Mountain Hideaway" : "Coastal Hideaway"}
              </div>
            </div>
          </Link>
          <Link
            className="text-sm"
            href={
              juniper
                ? "/properties/alder-and-tide"
                : "/properties/juniper-house"
            }
          >
            {juniper ? "Alder & Tide" : "Juniper House"}
          </Link>
          <Link
            href="/admin"
            className="text-sm font-medium flex gap-1 items-center"
          >
            Staff portal <ArrowUpRight size={14} />
          </Link>
        </div>
      </header>
      <main className="shell py-10 lg:py-14">
        <div className="flex gap-2 items-center eyebrow text-[#6b8275] mb-4">
          <MapPin size={14} /> Fictional {juniper ? "hilltop" : "coastal"}{" "}
          retreat · Thailand
        </div>
        <h1 className="serif text-5xl sm:text-7xl max-w-4xl leading-[.98] mb-5">
          {juniper ? (
            <>
              Above the trees, <i>at ease.</i>
            </>
          ) : (
            <>
              A little room to <i>slow down.</i>
            </>
          )}
        </h1>
        <p className="text-[#607267] text-base sm:text-lg max-w-2xl leading-relaxed mb-8">
          {juniper
            ? "Settle into a timber loft high on Juniper Ridge. Open the terrace doors to pine-scented air and watch the mist lift from the valley."
            : "Wake to gentle coastal light, step outside to a quiet garden, and stay a while. A private suite designed for slow mornings and unhurried nights."}
        </p>
        <div className="grid lg:grid-cols-[1.14fr_1fr] gap-7 items-start">
          <div>
            {juniper ? (
              <svg
                className="hero-photo"
                viewBox="0 0 720 500"
                role="img"
                aria-label="Pine Loft at sunrise"
              >
                <rect width="720" height="500" fill="#f3d9ac" />
                <circle cx="500" cy="140" r="74" fill="#fff4cd" />
                <path
                  d="M0 190L145 88 340 240 610 113 720 190V500H0"
                  fill="#96a18c"
                />
                <path d="M0 270Q280 120 720 340V500H0" fill="#486759" />
                <path d="M0 400Q430 238 720 316V500H0" fill="#244337" />
                <path d="M238 369V270L361 176 490 270V369" fill="#b66f42" />
                <path
                  d="M202 281L360 145 525 281H486L360 181 240 281"
                  fill="#292e2a"
                />
                <path
                  d="M279 365V285H344V365M370 365V285H438V365"
                  fill="#ffdc8c"
                />
                {[30, 98, 166, 564, 644, 704].map((x, i) => (
                  <path
                    key={x}
                    transform={"translate(" + x + " " + (i % 3) * 31 + ")"}
                    d="M0 90L-48 230H-30L-70 340H-43L-85 450H85L43 340H70L30 230H48Z"
                    fill="#15352e"
                  />
                ))}
              </svg>
            ) : (
              <img
                src="/images/alder-suite.svg"
                alt="Garden suite overlooking the bay at sunset"
                className="hero-photo"
              />
            )}
            <div className="flex flex-wrap gap-5 my-6 text-sm text-[#52655a]">
              <span className="flex items-center gap-2">
                <BedDouble size={18} /> {juniper ? "Queen bed" : "King bed"}
              </span>
              <span className="flex items-center gap-2">
                <Leaf size={18} /> Private terrace
              </span>
              <span className="flex items-center gap-2">
                <Wifi size={18} /> Fast Wi-Fi
              </span>
              <span className="flex items-center gap-2">
                <Waves size={18} />{" "}
                {juniper ? "Forest views" : "Coastal garden"}
              </span>
            </div>
            <hr className="border-[#dce2da] my-5" />
            <p className="eyebrow text-[#7c887e] mb-2">The accommodation</p>
            <h2 className="serif text-3xl">
              {juniper ? "Pine Loft" : "Garden Suite"}
            </h2>
            <p className="mt-3 leading-relaxed text-[#52655a]">
              {juniper
                ? "A private reading nook, a queen bed and a terrace overlooking the valley. The whole loft is yours."
                : "Natural materials, warm tones and a restful outlook. Two individual Garden Suites may be booked independently or together as the Entire Garden Wing. Their inventory is shared in real time."}
            </p>
            <div className="mt-6 rounded-xl border border-[#dce2da] bg-[#f0f3ec] p-5">
              <span className="eyebrow">Behind the stay</span>
              <p className="text-sm leading-relaxed mt-2">
                This is a live technical demonstration of Short Stays, not a
                real hotel. Explore overlapping capacity, flexible rate plans,
                temporary holds and versioned cancellation terms.
              </p>
            </div>
          </div>
          <aside className="lg:sticky lg:top-5">
            <BookingWidget />
          </aside>
        </div>
      </main>
      <footer className="border-t border-[#dce2da] shell flex flex-wrap justify-between gap-3 py-6 text-xs text-[#5e7264]">
        <span>{name} · Fictional property · Original illustrations</span>
        <span>Powered by Short Stays · Laravel / MariaDB / Next.js</span>
      </footer>
    </>
  );
}
