import type { Metadata } from "next";
import { AdminThemeProvider } from "@/components/admin-theme";
export const metadata: Metadata = {
  title: { absolute: "Short Stays | Admin" },
  description: "Short Stays accommodation management portal",
};
export default function AdminLayout({
  children,
}: {
  children: React.ReactNode;
}) {
  return <AdminThemeProvider>{children}</AdminThemeProvider>;
}
