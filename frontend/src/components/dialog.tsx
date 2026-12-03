'use client';

import { useId, useRef, type ReactNode } from 'react';
import { Button } from './ui';

export function Dialog({
  trigger,
  title,
  children,
  drawer = false,
}: {
  trigger: string;
  title: string;
  children: ReactNode;
  drawer?: boolean;
}) {
  const dialog = useRef<HTMLDialogElement>(null);
  const button = useRef<HTMLButtonElement>(null);
  const id = useId();
  return (
    <>
      <Button ref={button} variant="outline" onClick={() => dialog.current?.showModal()}>
        {trigger}
      </Button>
      <dialog
        ref={dialog}
        aria-labelledby={id}
        onClose={() => button.current?.focus()}
        className={`jm-card fixed max-h-dvh overflow-auto p-6 shadow-(--shadow-overlay) ${drawer ? 'inset-y-0 end-0 start-auto h-dvh w-full max-w-sm rounded-none' : 'm-auto w-[min(28rem,calc(100%-2rem))]'}`}
      >
        <h2 id={id} className="mb-3 text-xl font-semibold">
          {title}
        </h2>
        {children}
        <form method="dialog" className="mt-4">
          <Button type="submit" variant="secondary">
            Close
          </Button>
        </form>
      </dialog>
    </>
  );
}
