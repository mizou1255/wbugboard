import { createApp, ref, watchEffect } from "vue";
import css from "@/css/ui.css?inline";
import { loadFont } from "@/js/font";

const KEY = "wbbd-theme";

export const theme = ref(localStorage.getItem(KEY) === "dark" ? "dark" : "light");

export function toggleTheme() {
  theme.value = theme.value === "dark" ? "light" : "dark";
  localStorage.setItem(KEY, theme.value);
}

/** Monte une interface dans un Shadow DOM, à l'abri du style de la page (et inversement). */
export function mountApp(host, component) {
  const sheet = new CSSStyleSheet();
  sheet.replaceSync(css);
  const shadow = host.attachShadow({ mode: "open" });
  shadow.adoptedStyleSheets = [sheet];

  const root = document.createElement("div");
  root.className = "root";
  shadow.append(root);
  watchEffect(() => (root.dataset.theme = theme.value));

  // Saisir du texte ici ne doit pas déclencher les raccourcis de la page.
  for (const type of ["keydown", "keyup", "keypress"]) {
    host.addEventListener(type, (event) => event.stopPropagation());
  }
  loadFont();
  createApp(component).mount(root);
}
