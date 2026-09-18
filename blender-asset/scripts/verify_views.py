"""Reopen the saved blend, render rear comparison, assemble unretouched contact sheet."""
import bpy,json,numpy as np
from pathlib import Path
from mathutils import Vector
ROOT=Path(__file__).resolve().parents[1]
bpy.ops.wm.open_mainfile(filepath=str(ROOT/'backpack-enhanced.blend'))
scene=bpy.context.scene
bag=next(o for o in scene.objects if o.type=='MESH')
assert len([n for m in bag.data.materials for n in m.node_tree.nodes if n.type=='TEX_IMAGE' and n.image.packed_file])==3
size=1.0672149658203125
scene.camera.location=Vector((1.5,2.8,1.0))*size
scene.camera.rotation_euler=(-scene.camera.location).to_track_quat('-Z','Y').to_euler()
scene.cycles.samples=32
scene.render.filepath=str(ROOT/'renders/after-rear.png');bpy.ops.render.render(write_still=True)
for ob in list(scene.objects):
 if ob.type in {'MESH','EMPTY'}:bpy.data.objects.remove(ob,do_unlink=True)
bpy.ops.import_scene.gltf(filepath=str(ROOT/'backpack.glb'))
scene.render.filepath=str(ROOT/'renders/before-rear.png');bpy.ops.render.render(write_still=True)
def pixels(path):
 im=bpy.data.images.load(str(ROOT/path),check_existing=False);a=np.empty(len(im.pixels),dtype=np.float32);im.pixels.foreach_get(a)
 return a.reshape(im.size[1],im.size[0],4)
front=np.concatenate([pixels('renders/before.png'),pixels('renders/after.png')],axis=1)
rear=np.concatenate([pixels('renders/before-rear.png'),pixels('renders/after-rear.png')],axis=1)
# Blender pixels start at the lower-left; front comparison belongs on the upper row.
data=np.concatenate([rear,front],axis=0)
out=bpy.data.images.new('Before left - After right',width=data.shape[1],height=data.shape[0]);out.pixels.foreach_set(data.ravel());out.filepath_raw=str(ROOT/'renders/comparison.png');out.file_format='PNG';out.save()
r=json.loads((ROOT/'docs/validation.json').read_text());r['blend_reopened']=True;r['packed_texture_count']=3;r['rear_comparison_rendered']=True
diff=np.abs(pixels('renders/after.png')[:,:,:3]-pixels('renders/roundtrip.png')[:,:,:3]);r['roundtrip_render_mean_pixel_delta']=float(diff.mean())
(ROOT/'docs/validation.json').write_text(json.dumps(r,indent=2))
