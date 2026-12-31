import type { ReactNode } from 'react';
import { CallBar } from '@/Components/site/CallBar';
import { Footer } from '@/Components/site/Footer';
import { Header } from '@/Components/site/Header';
import { Toast } from '@/Components/ui/Toast';

export default function SiteLayout({ children }: { children: ReactNode }) {
    return (
        <div className="flex min-h-screen flex-col pb-20 md:pb-0">
            <a href="#main" className="sr-only focus:not-sr-only focus:p-3">Skip to content</a>
            <Header />
            <main id="main" className="flex-1">{children}</main>
            <Footer />
            <CallBar />
            <Toast />
        </div>
    );
}
