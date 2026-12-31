import type { Metadata } from "next";
import "./globals.css";
export const metadata: Metadata = {
  title: "Short Stays",
  description:
    "Original fictional boutique accommodation booking demonstration",
};
export default function RootLayout({
  children,
}: {
  children: React.ReactNode;
}) {
  return (
    <html lang="en">
      <body>{children}</body>
    </html>
  );
}
