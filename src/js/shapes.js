/**
 * Annotations, en pixels de l'image. Le même tracé sert à l'affichage (SVG) et à
 * l'image envoyée (canvas).
 */
export const PATH_TYPES = ["rect", "ellipse", "arrow", "pencil", "mask"];

export function shapePath({ type, x1, y1, x2, y2, points, width }) {
  if (type === "pencil") {
    return `M${points.map((point) => point.join(" ")).join("L")}`;
  }
  if (type === "ellipse") {
    const rx = Math.abs(x2 - x1) / 2;
    const ry = Math.abs(y2 - y1) / 2;
    return `M${Math.min(x1, x2)} ${(y1 + y2) / 2}a${rx} ${ry} 0 1 0 ${rx * 2} 0a${rx} ${ry} 0 1 0 ${-rx * 2} 0Z`;
  }
  if (type === "arrow") {
    const angle = Math.atan2(y2 - y1, x2 - x1);
    const head = Math.min(width * 5, Math.hypot(x2 - x1, y2 - y1));
    const wing = (delta) => `${x2 - head * Math.cos(angle + delta)} ${y2 - head * Math.sin(angle + delta)}`;
    return `M${x1} ${y1}L${x2} ${y2}M${wing(0.5)}L${x2} ${y2}L${wing(-0.5)}`;
  }
  return `M${x1} ${y1}H${x2}V${y2}H${x1}Z`;
}

export function moveShape(shape, dx, dy) {
  if (shape.points) {
    shape.points = shape.points.map(([x, y]) => [x + dx, y + dy]);
    return;
  }
  shape.x1 += dx;
  shape.y1 += dy;
  if (shape.x2 !== undefined) {
    shape.x2 += dx;
    shape.y2 += dy;
  }
}

export const fontSize = (shape) => 10 + shape.width * 4;

export const FONT = "system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif";

/** @returns {Promise<Blob>} Capture recadrée, avec ses annotations. */
export function exportImage(image, shapes, view) {
  const canvas = document.createElement("canvas");
  canvas.width = Math.round(view.width);
  canvas.height = Math.round(view.height);
  const context = canvas.getContext("2d");
  context.translate(-view.x, -view.y);
  context.drawImage(image, 0, 0);
  context.lineCap = context.lineJoin = "round";
  context.textBaseline = "top";

  for (const shape of shapes) {
    context.lineWidth = shape.width;
    context.strokeStyle = context.fillStyle = shape.color;
    if (shape.type === "mask") {
      context.fill(new Path2D(shapePath(shape)));
    } else if (shape.type === "text") {
      context.font = `600 ${fontSize(shape)}px ${FONT}`;
      context.lineWidth = fontSize(shape) / 5;
      context.strokeStyle = "#fff";
      context.strokeText(shape.text, shape.x1, shape.y1);
      context.fillText(shape.text, shape.x1, shape.y1);
    } else {
      context.stroke(new Path2D(shapePath(shape)));
    }
  }
  return new Promise((resolve, reject) => {
    canvas.toBlob((blob) => (blob ? resolve(blob) : reject(new Error("toBlob"))), "image/png");
  });
}
