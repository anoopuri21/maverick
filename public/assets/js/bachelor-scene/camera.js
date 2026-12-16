/*
 * Camera rig: applies the scroll-defined pose with light damping and adds
 * the optional pointer parallax as a secondary offset only.
 *
 * The narrative pose comes exclusively from the scroll director (via
 * interpolated state); pointer input never changes story position — it
 * contributes a tiny, damped positional/look-at offset on top, and only
 * when the caller passes a non-zero pointer (touch/reduced-motion users
 * get a zeroed pointer object).
 */

const POINTER_POSITION = 0.1; // world units at pointer = ±1
const POINTER_TARGET = 0.045;
const DAMP_RATE = 12; // exponential follow rate (1/s)

export function createCameraRig(camera) {
  const pose = { x: 0, y: 0.15, z: 4.6, tx: 0, ty: 0, tz: 0 };
  let initialised = false;
  let lastPointerX = 0;
  let lastPointerY = 0;

  const follow = (current, target, rate) => current + (target - current) * rate;

  return {
    /**
     * Apply the scroll pose + damped pointer offset.
     * @param {object} p — interpolated state (p.camera = pose keyframe)
     * @param {{x: number, y: number}} pointer — damped pointer offset (±1)
     * @param {number} dt — seconds since last frame
     * @returns {boolean} true when the camera actually moved this frame
     *   (pose still catching up, or the pointer offset changed) — lets the
     *   caller skip GPU work while the scene is genuinely still.
     */
    update(p, pointer, dt) {
      const rate = 1 - Math.exp(-DAMP_RATE * Math.max(dt, 0));
      let moved = false;
      if (!initialised) {
        Object.assign(pose, p.camera);
        initialised = true;
      } else {
        const px0 = pose.x;
        const py0 = pose.y;
        const pz0 = pose.z;
        const ptx0 = pose.tx;
        const pty0 = pose.ty;
        const ptz0 = pose.tz;
        pose.x = follow(pose.x, p.camera.x, rate);
        pose.y = follow(pose.y, p.camera.y, rate);
        pose.z = follow(pose.z, p.camera.z, rate);
        pose.tx = follow(pose.tx, p.camera.tx, rate);
        pose.ty = follow(pose.ty, p.camera.ty, rate);
        pose.tz = follow(pose.tz, p.camera.tz, rate);
        moved =
          Math.abs(pose.x - px0) > 1e-4 ||
          Math.abs(pose.y - py0) > 1e-4 ||
          Math.abs(pose.z - pz0) > 1e-4 ||
          Math.abs(pose.tx - ptx0) > 1e-4 ||
          Math.abs(pose.ty - pty0) > 1e-4 ||
          Math.abs(pose.tz - ptz0) > 1e-4;
      }

      const px = pointer ? pointer.x : 0;
      const py = pointer ? pointer.y : 0;
      moved =
        moved ||
        Math.abs(px - lastPointerX) > 1e-4 ||
        Math.abs(py - lastPointerY) > 1e-4;
      lastPointerX = px;
      lastPointerY = py;

      camera.position.set(
        pose.x + px * POINTER_POSITION,
        pose.y + py * POINTER_POSITION * 0.7,
        pose.z
      );
      camera.lookAt(
        pose.tx + px * POINTER_TARGET,
        pose.ty + py * POINTER_TARGET * 0.7,
        pose.tz
      );
      return moved;
    },
    dispose() {
      initialised = false;
      lastPointerX = 0;
      lastPointerY = 0;
    },
  };
}
