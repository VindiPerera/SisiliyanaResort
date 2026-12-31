import { Hero } from '@/Components/site/Hero';
import { photo } from '@/lib/content';

type Props = { eyebrow: string; title: string; text: string; callLabel: string; image: string };

export function PageHero({ image, ...props }: Props) {
    return <Hero {...props} src={photo(image)} photoLabel={props.title} />;
}
