// Loads a page in a hidden same-site frame, as a visitor without a choice
// ("pending") or as one who agreed ("granted", see src/consent.ts), and
// returns the requests that go to other domains.

export type CheckMode = "pending" | "granted";

export interface Request {
  host: string;
  url: string;
  type: string;
}

/** Time for deferred scripts to load what they load */
const WAIT = 4000;
const TIMEOUT = 30000;

export function framedRequests(url: string, mode: CheckMode): Promise<Request[]> {
  return new Promise((resolve, reject) => {
    const frame = document.createElement("iframe");
    frame.setAttribute("aria-hidden", "true");
    frame.tabIndex = -1;
    frame.style.cssText = "position:fixed;left:-10000px;top:0;width:1280px;height:800px;border:0;";

    const target = new URL(url, location.origin);
    target.searchParams.set("consent-check", mode);
    // Unique per run, so the browser never answers from its HTTP cache with
    // a page from an earlier run (or an older version of the plugin)
    target.searchParams.set("consent-check-run", String(Date.now()));
    frame.src = target.href;

    const timeout = setTimeout(() => {
      frame.remove();
      reject(new Error("timeout"));
    }, TIMEOUT);

    frame.addEventListener("load", () => {
      setTimeout(() => {
        clearTimeout(timeout);
        try {
          const entries = frame.contentWindow!.performance.getEntriesByType(
            "resource",
          ) as PerformanceResourceTiming[];

          resolve(
            entries
              .map((entry) => ({ url: new URL(entry.name), type: entry.initiatorType }))
              // By hostname, so a dev server on another port doesn't count
              .filter(({ url }) => url.hostname !== location.hostname)
              .map(({ url, type }) => ({ host: url.host, url: url.pathname + url.search, type })),
          );
        } catch (error) {
          reject(error);
        } finally {
          frame.remove();
        }
      }, WAIT);
    });

    document.body.appendChild(frame);
  });
}

/** Requests in `after` that aren't in `before` */
export function added(before: Request[], after: Request[]): Request[] {
  const seen = new Set(before.map((request) => request.host + request.url));
  return after.filter((request) => !seen.has(request.host + request.url));
}
