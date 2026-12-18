import url from "@fontsource-variable/bricolage-grotesque/files/bricolage-grotesque-latin-wght-normal.woff2?url";

/** Police des titres. Déclarée sur le document : @font-face est ignoré dans un Shadow DOM. */
export function loadFont() {
  const font = new FontFace("WBBD Titre", `url(${url}) format("woff2")`, { weight: "200 800", display: "swap" });
  document.fonts.add(font); // Téléchargée seulement quand un titre s'affiche.
}
