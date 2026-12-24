import type { Metadata, Viewport } from 'next';
import './globals.css';

export const metadata: Metadata = {
  title: 'Wendi Nugraha Nurrahmansyah',
  description: 'Ultra-performance graphics and spatial engineering showcase (< 0.5ms SLA). Zero compromise.',
  icons: {
    icon: '/iconcbrn.png',
    shortcut: '/iconcbrn.png',
    apple: '/iconcbrn.png',
  },
};

export const viewport: Viewport = {
  width: 'device-width',
  initialScale: 1,
  maximumScale: 1,
  userScalable: false,
  themeColor: '#050811',
};

export default function RootLayout({
  children,
}: {
  children: React.ReactNode;
}) {
  return (
    <html lang="en" className="dark bg-[#050811]">
      <body className="bg-[#050811] text-[#f8fafc] antialiased overflow-hidden select-none">
        {children}
      </body>
    </html>
  );
}
