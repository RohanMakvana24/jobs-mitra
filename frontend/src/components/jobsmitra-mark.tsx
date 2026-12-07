import Image from 'next/image';

export function JobsMitraMark({ className }: { className?: string }) {
  return (
    <Image
      src="/brand/jobsmitra-mark.png"
      alt=""
      width={48}
      height={48}
      className={className}
      unoptimized
    />
  );
}
