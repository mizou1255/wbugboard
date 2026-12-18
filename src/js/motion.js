const EASE = "cubic-bezier(0.4, 0, 0.15, 1)";
const COLORS = ["#c92a5b", "#1c66c4", "#e39a1f", "#1b9a5c", "#7650ee"];

const calm = () => matchMedia("(prefers-reduced-motion: reduce)").matches;

/** Fait voler une image d'un cadre à un autre, puis la retire. */
export async function fly(image, host, from, to, duration = 520) {
  if (calm() || !from?.width || !to?.width) return;
  image.className = "flying";
  host.append(image);
  const frame = ({ x, y, width, height }) => ({ left: `${x}px`, top: `${y}px`, width: `${width}px`, height: `${height}px` });
  await image.animate([frame(from), frame(to)], { duration, easing: EASE, fill: "forwards" }).finished;
  image.remove();
}

/** Agrandit un élément depuis un cadre jusqu'à sa vraie place. */
export function growFrom(element, from, duration = 620) {
  if (calm() || !from?.width) return;
  const to = element.getBoundingClientRect();
  element.animate(
    [{ transformOrigin: "0 0", transform: `translate(${from.x - to.x}px, ${from.y - to.y}px) scale(${from.width / to.width}, ${from.height / to.height})` }, { transformOrigin: "0 0", transform: "none" }],
    { duration, easing: EASE },
  );
}

/** Un ticket résolu se fête : une gerbe de petits repères. */
export function celebrate(element) {
  if (calm() || !element) return;
  const { x, y, width, height } = element.getBoundingClientRect();
  const host = element.closest("dialog") ?? element.closest(".root");
  for (let index = 0; index < 22; index++) {
    const piece = document.createElement("i");
    piece.className = "confetti";
    piece.style.cssText = `left:${x + width / 2}px;top:${y + height / 2}px;background:${COLORS[index % COLORS.length]}`;
    host.append(piece);
    const angle = (index / 22) * Math.PI * 2;
    const reach = 60 + Math.random() * 90;
    const [dx, dy] = [Math.cos(angle) * reach, Math.sin(angle) * reach - 40];
    piece.animate(
      [
        { transform: "scale(0)", opacity: 1 },
        { transform: `translate(${dx}px, ${dy}px) rotate(${Math.random() * 300}deg)`, opacity: 1, offset: 0.45, easing: "ease-in" },
        { transform: `translate(${dx * 1.2}px, ${dy + 150}px) rotate(${Math.random() * 600}deg) scale(0.6)`, opacity: 0 },
      ],
      { duration: 1100 + Math.random() * 300, easing: "ease-out" },
    ).finished.then(() => piece.remove());
  }
}
