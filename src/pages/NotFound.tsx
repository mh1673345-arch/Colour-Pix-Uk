import Reveal from "../components/Reveal";
import Button from "../components/Button";

export default function NotFound() {
  return (
    <div className="mx-auto flex min-h-[60vh] max-w-xl flex-col items-center justify-center px-5 text-center">
      <Reveal>
        <p className="font-display text-7xl font-semibold text-gradient">404</p>
        <h1 className="mt-4 font-display text-2xl font-semibold text-ink">Page not found</h1>
        <p className="mt-2 text-muted">The page you're looking for doesn't exist or has moved.</p>
        <div className="mt-8">
          <Button to="/" size="lg">
            <span>Back to home</span>
          </Button>
        </div>
      </Reveal>
    </div>
  );
}
