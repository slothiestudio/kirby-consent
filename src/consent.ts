// Loads the configured scripts only after consent. The choice is kept in
// localStorage, which is exempt as storage needed to remember it.
//
// Other code can follow the choice: a "consent:change" event on document,
// with event.detail.granted, fires on load (if a choice is stored) and on
// every change.

type Choice = "granted" | "denied";
type CheckMode = "pending" | "granted";
type ScriptAttributes = Record<string, string | boolean | null>;

export interface ConsentChangeDetail {
  granted: boolean;
}

declare global {
  interface DocumentEventMap {
    "consent:change": CustomEvent<ConsentChangeDetail>;
  }
}

const KEY = "slothiestudio-consent";
const banner = document.getElementById("consent-banner");
let loaded = false;

// While the banner shows, reserve its height at the bottom of the viewport,
// so keyboard focus and anchor jumps don't land behind it (WCAG 2.4.11).
// The height is also in --consent-space on <html>, to lift fixed elements.
const root = document.documentElement;

function reserveSpace(banner: HTMLElement): void {
  const top = banner.getBoundingClientRect().top;
  const space = top > 0 ? `${Math.ceil(window.innerHeight - top)}px` : "";
  root.style.scrollPaddingBottom = space;
  if (space) root.style.setProperty("--consent-space", space);
  else root.style.removeProperty("--consent-space");
}

// Focus only scrolls when the element is outside the viewport, so an element
// that is in view but behind the banner gets scrolled clear of it here.
function revealFocus(banner: HTMLElement, event: FocusEvent): void {
  const target = event.target;
  if (banner.hidden || !(target instanceof Element) || banner.contains(target)) return;

  const box = target.getBoundingClientRect();
  const cover = banner.getBoundingClientRect();
  const overlaps =
    box.bottom > cover.top &&
    box.top < cover.bottom &&
    box.right > cover.left &&
    box.left < cover.right;
  if (overlaps) target.scrollIntoView({ block: "nearest" });
}

let watching = false;

function show(banner: HTMLElement): void {
  banner.hidden = false;
  reserveSpace(banner);
  if (watching) return;
  watching = true;

  document.addEventListener("focusin", (event) => revealFocus(banner, event));
  window.addEventListener("resize", () => !banner.hidden && reserveSpace(banner));
  if ("ResizeObserver" in window) {
    new ResizeObserver(() => !banner.hidden && reserveSpace(banner)).observe(banner);
  }
}

function hide(banner: HTMLElement): void {
  banner.hidden = true;
  root.style.scrollPaddingBottom = "";
  root.style.removeProperty("--consent-space");
}

// The browser can refuse storage (strict privacy settings, blocked site
// data): then the choice only lasts for this page, and the banner returns on
// the next one. It must still close, so these never throw.
function readChoice(): string | null {
  try {
    return localStorage.getItem(KEY);
  } catch {
    return null;
  }
}

function storeChoice(choice: Choice): void {
  try {
    localStorage.setItem(KEY, choice);
  } catch {
    // Not stored: see readChoice
  }
}

function isChoice(value: unknown): value is Choice {
  return value === "granted" || value === "denied";
}

function loadScripts(): void {
  if (loaded) return;
  loaded = true;

  const json = document.getElementById("consent-scripts")?.textContent || "[]";
  const scripts = JSON.parse(json) as ScriptAttributes[];

  for (const attributes of scripts) {
    const script = document.createElement("script");
    for (const [name, value] of Object.entries(attributes)) {
      if (value === true) script.setAttribute(name, "");
      else if (typeof value === "string") script.setAttribute(name, value);
    }
    document.head.appendChild(script);
  }
}

function apply(choice: Choice): void {
  const granted = choice === "granted";
  if (granted) loadScripts();
  document.dispatchEvent(new CustomEvent("consent:change", { detail: { granted } }));
}

// The Panel's consent check loads pages in a frame with ?consent-check=pending
// (as if no choice was made) or =granted (as if agreed), without storing
// anything. Only honoured inside a frame of this same site, so a shared link
// can never load scripts without consent.
function checkMode(): CheckMode | null {
  try {
    if (window.top === window || window.top?.location.origin !== location.origin) return null;
  } catch {
    return null;
  }

  const mode = new URLSearchParams(location.search).get("consent-check");
  return mode === "pending" || mode === "granted" ? mode : null;
}

function init(banner: HTMLElement): void {
  const check = checkMode();

  if (check) {
    if (check === "granted") apply("granted");
    return;
  }

  const stored = readChoice();
  if (isChoice(stored)) apply(stored);
  else show(banner);

  banner.addEventListener("click", (event) => {
    const button = (event.target as Element).closest<HTMLElement>("[data-consent]");
    const choice = button?.dataset.consent;
    if (!isChoice(choice)) return;

    hide(banner);
    storeChoice(choice);

    // Scripts already running can't be unloaded: reload the page without them
    if (choice === "denied" && loaded) location.reload();
    else apply(choice);
  });
}

if (banner) init(banner);
