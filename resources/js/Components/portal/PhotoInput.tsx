import { useId, useState } from 'react';
import { resizePhoto } from '@/lib/resizePhoto';

export function PhotoInput({ label, multiple, onPick, error }: { label: string; multiple?: boolean; onPick: (files: File[]) => void; error?: string }) {
    const id = useId();
    const [previews, setPreviews] = useState<string[]>([]);
    const [problem, setProblem] = useState('');

    const pick = async (list: FileList | null) => {
        setProblem('');
        try {
            const files = await Promise.all([...(list ?? [])].map(resizePhoto));
            setPreviews(files.map((f) => URL.createObjectURL(f)));
            onPick(files);
        } catch {
            setProblem('That file is not a photo this browser can open.');
        }
    };

    return (
        <div className="flex flex-col gap-1.5">
            <label htmlFor={id} className="text-xs font-extrabold">{label}</label>
            <input id={id} type="file" accept="image/*" multiple={multiple} onChange={(e) => pick(e.target.files)} className="rounded-control border border-field bg-white p-2.5 text-sm" />
            <div className="flex flex-wrap gap-2">{previews.map((src) => <img key={src} src={src} alt="Selected" className="h-20 rounded-lg object-cover" />)}</div>
            {(problem || error) && <p className="text-xs font-semibold text-[#7a1f10]">{problem || error}</p>}
        </div>
    );
}
