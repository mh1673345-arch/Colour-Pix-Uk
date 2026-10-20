import { type ReactNode } from "react";
import { Link } from "react-router-dom";
import { cn } from "../utils/cn";

type CommonProps = {
  children: ReactNode;
  className?: string;
  variant?: "primary" | "secondary" | "ghost";
  size?: "sm" | "md" | "lg";
};

type ButtonAsLink = CommonProps & {
  to: string;
  href?: never;
  onClick?: never;
  type?: never;
};

type ButtonAsAnchor = CommonProps & {
  href: string;
  to?: never;
  onClick?: never;
  type?: never;
};

type ButtonAsButton = CommonProps & {
  to?: never;
  href?: never;
  onClick?: () => void;
  type?: "button" | "submit";
  disabled?: boolean;
};

type ButtonProps = ButtonAsLink | ButtonAsAnchor | ButtonAsButton;

const sizes = {
  sm: "px-4 py-2 text-sm",
  md: "px-5 py-3 text-sm",
  lg: "px-7 py-3.5 text-base",
};

export default function Button({ children, className, variant = "primary", size = "md", ...rest }: ButtonProps) {
  const base = cn(
    "group relative inline-flex items-center justify-center gap-2 rounded-full font-semibold tracking-tight",
    "transition-all duration-300 ease-out will-change-transform",
    "focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-accent-blue",
    "disabled:opacity-60 disabled:cursor-not-allowed disabled:pointer-events-none",
    sizes[size]
  );

  const variants = {
    primary: cn(
      "bg-ink text-white hover:-translate-y-0.5 hover:shadow-lg hover:shadow-ink/10",
      "before:absolute before:inset-0 before:rounded-full before:bg-accent-gradient before:opacity-0",
      "before:transition-opacity before:duration-300 hover:before:opacity-100",
      "[&>span]:relative"
    ),
    secondary: cn(
      "bg-white text-ink border border-line hover:-translate-y-0.5 hover:border-transparent hover:shadow-lg hover:shadow-ink/5",
      "hover:bg-gradient-to-r hover:from-cyan-50 hover:via-blue-50 hover:to-purple-50"
    ),
    ghost: "bg-transparent text-ink hover:text-accent-blue",
  };

  const content = <span className="relative z-10 inline-flex items-center gap-2">{children}</span>;

  const classes = cn(base, variants[variant], className);

  if ("to" in rest && rest.to) {
    return (
      <Link to={rest.to} className={classes}>
        {content}
      </Link>
    );
  }
  if ("href" in rest && rest.href) {
    return (
      <a href={rest.href} className={classes}>
        {content}
      </a>
    );
  }
  return (
    <button
      type={(rest as ButtonAsButton).type ?? "button"}
      onClick={(rest as ButtonAsButton).onClick}
      disabled={(rest as ButtonAsButton).disabled}
      className={classes}
    >
      {content}
    </button>
  );
}
