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

  const stored = localStorage.getItem(KEY);
  if (isChoice(stored)) apply(stored);
  else banner.hidden = false;

  banner.addEventListener("click", (event) => {
    const button = (event.target as Element).closest<HTMLElement>("[data-consent]");
    const choice = button?.dataset.consent;
    if (!isChoice(choice)) return;

    localStorage.setItem(KEY, choice);
    banner.hidden = true;

    // Scripts already running can't be unloaded: reload the page without them
    if (choice === "denied" && loaded) location.reload();
    else apply(choice);
  });

  for (const button of document.querySelectorAll<HTMLElement>("[data-consent-open]")) {
    button.addEventListener("click", () => {
      banner.hidden = false;
      banner.querySelector("button")?.focus();
    });
  }
}

if (banner) init(banner);
