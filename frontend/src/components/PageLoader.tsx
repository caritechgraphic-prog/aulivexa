export function PageLoader() {
  return (
    <div role="status" aria-label="A carregar" className="flex min-h-[60vh] items-center justify-center">
      <div className="h-10 w-10 animate-spin rounded-full border-4 border-primary-500 border-t-transparent" />
    </div>
  );
}
