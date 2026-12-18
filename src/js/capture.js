export const PREVIEW_NAME = "wbbd-preview";

/** Capture la zone visible d'une fenêtre (la page, ou l'aperçu dans l'iframe). */
export async function captureViewport(win) {
  const { default: html2canvas } = await import("html2canvas-pro");

  return html2canvas(win.document.body, {
    useCORS: true,
    logging: false,
    scale: Math.min(window.devicePixelRatio || 1, 2),
    x: win.scrollX,
    y: win.scrollY,
    width: win.innerWidth,
    height: win.innerHeight,
    ignoreElements: (element) => element.id === "wbbd-widget",
  });
}

/** Contexte technique joint au ticket. */
export function browserInfo(win) {
  return {
    url: win.location.href,
    title: win.document.title,
    userAgent: navigator.userAgent,
    browserLanguage: navigator.language,
    platform: navigator.platform,
    screenResolution: `${window.screen.width}x${window.screen.height}`,
    viewportSize: `${win.innerWidth}x${win.innerHeight}`,
    referrer: document.referrer,
  };
}
