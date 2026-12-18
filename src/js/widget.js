import { mountApp } from "@/js/mount";
import { PREVIEW_NAME } from "@/js/capture";
import Widget from "@/components/Widget.vue";

const host = document.getElementById("wbbd-widget");

// Dans l'aperçu mobile ou tablette, la page est affichée sans le widget.
if (host && window.name !== PREVIEW_NAME) {
  mountApp(host, Widget);
}
