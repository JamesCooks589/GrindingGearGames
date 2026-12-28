/**
 * The maths behind the gears: where each one sits and how far it has turned.
 *
 * Two gears mesh when their teeth are the same size, so a gear's radius follows
 * from its tooth count. Turning one by an angle turns its neighbour the other
 * way by (its teeth / neighbour's teeth) of that angle.
 */
define(function () {
  'use strict';

  // Radius gained per tooth. Every gear shares it, which is what lets them mesh.
  var RADIUS_PER_TOOTH = 0.0225;

  function radius(teeth) {
    return teeth * RADIUS_PER_TOOTH;
  }

  /**
   * Each part is the driver, `{ teeth, x, y }`, or is attached to an earlier part:
   *   { teeth, meshes: index, at: radians }  touching it, in that direction
   *   { teeth, axle: index }                 behind it on the same axle
   */
  function build(parts) {
    var gears = [];

    parts.forEach(function (part) {
      var gear = { teeth: part.teeth, radius: radius(part.teeth), layer: 0, part: part };
      var parent;

      if (part.meshes !== undefined) {
        parent = gears[part.meshes];
        gear.x = parent.x + Math.cos(part.at) * (parent.radius + gear.radius);
        gear.y = parent.y + Math.sin(part.at) * (parent.radius + gear.radius);
        gear.layer = parent.layer;
      } else if (part.axle !== undefined) {
        parent = gears[part.axle];
        gear.x = parent.x;
        gear.y = parent.y;
        gear.layer = parent.layer + 1;
      } else {
        gear.x = part.x;
        gear.y = part.y;
      }

      gears.push(gear);
    });

    return gears;
  }

  /** The angle of every gear once the driver has turned by `drive` radians. */
  function angles(gears, drive) {
    var result = [];

    gears.forEach(function (gear) {
      var part = gear.part;
      var parent;

      if (part.meshes !== undefined) {
        parent = gears[part.meshes];
        // Half a tooth of offset puts this gear's gap where the parent's tooth is.
        result.push(
          part.at + Math.PI -
          (Math.PI - parent.teeth * (part.at - result[part.meshes])) / gear.teeth
        );
      } else if (part.axle !== undefined) {
        result.push(result[part.axle]);
      } else {
        result.push(drive);
      }
    });

    return result;
  }

  return { build: build, angles: angles, radius: radius };
});
