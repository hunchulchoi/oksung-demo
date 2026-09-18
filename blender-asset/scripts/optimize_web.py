"""Make a portable web GLB by replacing only embedded image buffer views.
Geometry/accessors/nodes remain byte-for-byte identical to the enhanced GLB.
Blender -b -t 6 --python scripts/optimize_web.py
"""
import bpy,hashlib,json,struct,numpy as np
from pathlib import Path
from mathutils.kdtree import KDTree
ROOT=Path(__file__).resolve().parents[1]
OUT=ROOT/'textures/web';OUT.mkdir(parents=True,exist_ok=True)
def sha(p):return hashlib.sha256(p.read_bytes()).hexdigest()
masters={name:sha(ROOT/name) for name in ['backpack-enhanced.glb','backpack-enhanced.blend']}
raw=(ROOT/'backpack-enhanced.glb').read_bytes()
n=struct.unpack_from('<I',raw,12)[0];g=json.loads(raw[20:20+n]);binary=raw[28+n:]
bpy.ops.wm.open_mainfile(filepath=str(ROOT/'backpack-enhanced.blend'))
scene=bpy.context.scene
bag=next(o for o in scene.objects if o.type=='MESH')
reference=[bag.matrix_world@v.co for v in bag.data.vertices]
pbr=g['materials'][0]['pbrMetallicRoughness']
roles={g['textures'][pbr['baseColorTexture']['index']]['source']:('basecolor',1024,'JPEG'),
 g['textures'][pbr['metallicRoughnessTexture']['index']]['source']:('orm',512,'PNG'),
 g['textures'][g['materials'][0]['normalTexture']['index']]['source']:('normal',1024,'PNG')}
replacement={};stats={}
for i,(role,size,fmt) in roles.items():
 source=ROOT/'textures'/f'backpack-{role}.png'
 im=bpy.data.images.load(str(source),check_existing=False)
 im.colorspace_settings.name='sRGB' if role=='basecolor' else 'Non-Color'
 im.scale(size,size)
 if role=='normal':
  # Mipmap-like filtering needs tangent vector renormalization.
  a=np.empty(size*size*4,dtype=np.float32);im.pixels.foreach_get(a);a=a.reshape(-1,4)
  v=a[:,:3]*2-1;v/=np.maximum(np.linalg.norm(v,axis=1,keepdims=True),1e-8);a[:,:3]=v*.5+.5;im.pixels.foreach_set(a.ravel())
 path=OUT/f'backpack-{role}.{ "jpg" if fmt=="JPEG" else "png"}'
 im.filepath_raw=str(path);im.file_format=fmt;im.save(quality=85)
 data=path.read_bytes();replacement[g['images'][i]['bufferView']]=data
 g['images'][i]['mimeType']='image/jpeg' if fmt=='JPEG' else 'image/png'
 stats[role]={'resolution':size,'format':fmt,'bytes':len(data)}
# Repack each view, preserving all non-image bytes and glTF nodes/accessors.
chunks=bytearray();preserved=True
for i,bv in enumerate(g['bufferViews']):
 old=binary[bv.get('byteOffset',0):bv.get('byteOffset',0)+bv['byteLength']]
 payload=replacement.get(i,old)
 while len(chunks)%4:chunks.append(0)
 bv['byteOffset']=len(chunks);bv['byteLength']=len(payload);chunks.extend(payload)
 if i not in replacement:preserved=preserved and payload==old
g['buffers'][0]['byteLength']=len(chunks)
while len(chunks)%4:chunks.append(0)
j=json.dumps(g,separators=(',',':')).encode();j+=b' '*((-len(j))%4)
data=struct.pack('<III',0x46546c67,2,28+len(j)+len(chunks))+struct.pack('<II',len(j),0x4e4f534a)+j+struct.pack('<II',len(chunks),0x004e4942)+chunks
path=ROOT/'backpack-web.glb';path.write_bytes(data)
assert all(sha(ROOT/k)==v for k,v in masters.items())
# Render the actual exported GLB using the master's unchanged studio.
for ob in list(scene.objects):
 if ob.type in {'MESH','EMPTY'}:bpy.data.objects.remove(ob,do_unlink=True)
bpy.ops.import_scene.gltf(filepath=str(path))
rt=next(o for o in scene.objects if o.type=='MESH');pts=[rt.matrix_world@v.co for v in rt.data.vertices]
kd=KDTree(len(pts))
for i,p in enumerate(pts):kd.insert(p,i)
kd.balance()
scene.render.filepath=str(ROOT/'renders/web.png');bpy.ops.render.render(write_still=True)
def bounds(vs):return [[fn(v[i] for v in vs) for i in range(3)] for fn in [min,max]]
oldb,newb=bounds(reference),bounds(pts)
r={'sha256':{**masters,'backpack-web.glb':sha(path)},'original_bytes':len(raw),'web_bytes':len(data),'reduction_percent':100*(1-len(data)/len(raw)),'textures':stats,'geometry_buffer_views_identical':preserved,'max_geometry_delta':max(kd.find(p)[2] for p in reference),'max_bounds_delta':max(abs(a-b) for aa,bb in zip(oldb,newb) for a,b in zip(aa,bb)),'roundtrip_rendered':True,'limitations':['Actual browser/mobile GPU performance untested','Less texture detail at extreme zoom than 2K master']}
(ROOT/'docs/web-validation.json').write_text(json.dumps(r,indent=2));print(json.dumps(r,indent=2))
