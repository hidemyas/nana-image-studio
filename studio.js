/* global wp, ajaxurl, wpAiImg, uploadSuccess */
(() => {
	'use strict';
	const { createElement: h, createRoot, useState, useEffect, useRef } = wp.element;
	const c = wpAiImg;
	const { __ } = wp.i18n;
	const icon = name => h('span', {className:'dashicons dashicons-' + name, 'aria-hidden':true});
	const button = (label, onClick, className='', disabled=false, glyph) =>
		h('button', {type:'button', onClick, className, disabled}, glyph && icon(glyph), label);
	const input = (label, props, tag='input', children=null) =>
		h('label', {className:'wa-field'}, label, h(tag, props, children));
	const status = (message, error=false) => message && h('div', {role:'status', className:error?'wa-error':'wa-ok'}, message);
	const brand = title => h('div',{className:'wa-brand'},h('img',{src:c.logo,alt:'',width:44,height:44}),h('div',null,
		h('strong',null,h('span',null,'Nana'),' Image Studio'),h('small',null,title)));
	const options = entries => entries.map(([value,label]) => h('option',{key:value,value},label));
	const closeText = __( 'Close', 'nana-image-studio' );
	async function call(op, args={}) {
		const body = new FormData();
		Object.entries({action:'nana_studio',nonce:c.nonce,op,...args}).forEach(([k,v])=>body.append(k,v));
		const res = await fetch(ajaxurl,{method:'POST',body});
		const data = await res.json().catch(()=>null);
		if (!data?.success) throw Error(data?.data || __( 'Request failed. Check session and upload limits.', 'nana-image-studio' ));
		return data.data;
	}

	const tools = [
		['scene','art',__( 'Create scene', 'nana-image-studio' )],
		['crop','image-crop',__( 'Crop', 'nana-image-studio' )],
		['erase','editor-removeformatting',__( 'Remove object', 'nana-image-studio' )],
		['bg','images-alt2',__( 'Remove background', 'nana-image-studio' )],
		['up','fullscreen-alt',__( 'Upscale', 'nana-image-studio' )]
	];
	function Studio({item,finish}) {
		const {id,session,url,name} = item;
		const [edit,setEdit] = useState(!!item.library);
		const [tool,setTool] = useState(c.allowed && c.source ? 'scene' : 'crop');
		const [ratio,setRatio] = useState('1:1');
		const [target,setTarget] = useState(c.sizes.includes('2K')?'2K':'1K');
		const [source,setSource] = useState(null);
		const [rect,setRect] = useState(null);
		const drag = useRef(null);
		const [preset,setPreset] = useState(c.default);
		const [prompt,setPrompt] = useState(c.prompts[c.default][1]);
		const [region,setRegion] = useState(null);
		const [images,setImages] = useState([]);
		const [index,setIndex] = useState(-1);
		const [busy,setBusy] = useState('');
		const [msg,setMsg] = useState([]);
		const [zoom,setZoom] = useState(1);
		const [tokens,setTokens] = useState(null);
		const modal = useRef(null);
		const start = useRef(null);
		const selected = images[index];
		const api = (op,extra)=>call(op,{id,session,...extra});
		useEffect(()=>{
			const node = modal.current;
			node.showModal();
			const stopKeys = event=>event.stopPropagation();
			node.addEventListener('keydown',stopKeys);
			return ()=>{node.removeEventListener('keydown',stopKeys);node.close();};
		},[]);
		function exit() {
			if (busy || (images.some(x=>!x.saved) && !confirm(__( 'Discard unsaved results?', 'nana-image-studio' )))) return;
			api('close').catch(()=>{});
			finish();
		}
		function changeTool(value) {
			setTool(value);
			setIndex(-1);
			setZoom(1);
			setMsg([]);
			setPrompt({
				scene:c.prompts[preset][1],
				crop:'',
				erase:__( 'Remove the indicated object and reconstruct the texture and lighting.', 'nana-image-studio' ),
				bg:c.model==='gemini-nano-banana-3'?__( 'Isolate the product on a transparent PNG.', 'nana-image-studio' ):__( 'Isolate the product on pure white.', 'nana-image-studio' ),
				up:__( 'Enhance detail and sharpness. Preserve color, text and shape.', 'nana-image-studio' )
			}[value]);
		}
		async function generate() {
			setBusy('generate');
			setMsg([]);
			const box = tool==='erase' && region ? ' Target rectangle in percent from top left (x,y,width,height): '+region.map(Math.round).join(',')+'. Remove only the target object.' : '';
			try {
				const result = tool==='crop' ? await api('crop',area) : await api('generate',{prompt:prompt+box,tool,target});
				setImages([...images,...result.images]);
				setIndex(images.length);
				modal.current.scrollTop=0;
				setZoom(1);
				if (result.tokens!=null) setTokens((tokens||0)+result.tokens);
			} catch(e) { setMsg([e.message,true]); }
			finally { setBusy(''); }
		}
		async function save(op) {
			if (op==='replace' && !confirm(__( 'Replace media and close this session? Other unsaved results will be discarded.', 'nana-image-studio' ))) return;
			setBusy(op);
			setMsg([]);
			try {
				const result = await (await fetch(selected.url)).blob();
				const data = await api(op,{result,signature:selected.signature});
				if (wp.media?.attachment) {
					const model = wp.media.attachment(data.id);
					model.set(model.parse(data));
					if (op==='copy') wp.media.model.Attachments.all?.add(model,{at:0});
				}
				if (op==='replace') return finish();
				setImages(images.map((x,i)=>i===index?{...x,saved:true}:x));
				setMsg([__( 'Copy saved to Media Library.', 'nana-image-studio' )]);
			} catch(e) { setMsg([e.message,true]); }
			finally { setBusy(''); }
		}
		const cropping = tool==='crop' && !selected;
		const clamp = (n,a,b)=>Math.max(a,Math.min(n,b));
		const aspect = value=>value==='free'?0:value.split(':').reduce((a,b)=>a/b);
		function centered(value) {
			if (!source) return null;
			const r=aspect(value)||source.w/source.h;
			const w=Math.min(source.w,source.h*r)*0.9, h=w/r;
			return {x:(source.w-w)/2,y:(source.h-h)/2,width:w,height:h};
		}
		const frame=rect||centered(ratio);
		const area=frame && Object.fromEntries(Object.entries(frame).map(([k,v])=>[k,Math.round(v)]));
		if (area) {
			area.width=clamp(area.width,1,source.w-area.x);
			area.height=clamp(area.height,1,source.h-area.y);
		}
		function cropMove(e) {
			const d=drag.current;
			if (!d || d.id!==e.pointerId || busy) return;
			const b=e.currentTarget.getBoundingClientRect();
			const dx=(e.clientX-d.px)*source.w/b.width, dy=(e.clientY-d.py)*source.h/b.height;
			const {x,y,width,height,corner}=d;
			if (!corner) {
				setRect({x:clamp(x+dx,0,source.w-width),y:clamp(y+dy,0,source.h-height),width,height});
				return;
			}
			const sx=corner.endsWith('w')?-1:1, sy=corner.startsWith('n')?-1:1;
			const ax=sx<0?x+width:x, ay=sy<0?y+height:y;
			const maxW=sx<0?ax:source.w-ax, maxH=sy<0?ay:source.h-ay;
			const min=Math.min(source.w,source.h)*0.08;
			const r=aspect(ratio);
			let w=clamp(width+sx*dx,min,maxW), h=clamp(height+sy*dy,min,maxH);
			if (r) {
				w=clamp(width+(sx*dx*r+sy*dy)*r/(1+r*r),min*Math.max(1,r),Math.min(maxW,maxH*r));
				h=w/r;
			}
			setRect({x:sx<0?ax-w:ax,y:sy<0?ay-h:ay,width:w,height:h});
		}
		function cropOverlay() {
			const {x,y,width,height}=frame;
			return h('div',{className:'wa-mask',
				onPointerDown:e=>{
					if (busy || !e.isPrimary || e.button!==0 || e.target===e.currentTarget) return;
					e.currentTarget.setPointerCapture(e.pointerId);
					drag.current={...frame,id:e.pointerId,px:e.clientX,py:e.clientY,corner:e.target.dataset.corner};
				},onPointerMove:cropMove,onLostPointerCapture:()=>{drag.current=null;}
			},h('div',{className:'wa-bounds',style:{left:x/source.w*100+'%',top:y/source.h*100+'%',width:width/source.w*100+'%',height:height/source.h*100+'%'}},
				['nw','ne','sw','se'].map(k=>h('span',{key:k,'data-corner':k}))));
		}
		function choices(crop) {
			const label=crop?__( 'Aspect ratio', 'nana-image-studio' ):__( 'Target output', 'nana-image-studio' );
			const items=crop?['free','1:1','16:9','9:16','5:4','4:5','4:3','3:4','3:2','2:3']:['1K','2K','4K'];
			return h('div',{role:'group','aria-label':label,className:'wa-choice'},
				h('strong',null,label),h('div',{className:crop?'wa-ratios':'wa-sizes'},items.map(value=>{
					const r=crop?aspect(value):0;
					return h('button',{key:value,type:'button','aria-pressed':value===(crop?ratio:target),
						disabled:!crop&&!c.sizes.includes(value),onClick:()=>{
							if(crop){setRatio(value);setRect(null);setIndex(-1);setZoom(1);setMsg([]);}
							else setTarget(value);
						}},crop && h('span',{className:r?'':'wa-free',style:{width:20*Math.min(1,r||1),height:20/Math.max(1,r)}}),
						value==='free'?__( 'Free', 'nana-image-studio' ):value);
				})));
		}
		const drawing = tool==='erase' && !selected;
		function point(e) {
			const b=e.currentTarget.getBoundingClientRect();
			return [(e.clientX-b.left)/b.width,(e.clientY-b.top)/b.height].map(x=>Math.max(0,Math.min(100,x*100)));
		}
		function draw(e) {
			if (!start.current) return;
			const [a,b]=start.current, [x,y]=point(e);
			setRegion([Math.min(a,x),Math.min(b,y),Math.abs(a-x),Math.abs(b-y)]);
		}
		const title=__( 'Edit with AI', 'nana-image-studio' );
		const props={ref:modal,className:'wa '+(edit?'wa-editor':'wa-invite'),'aria-label':title,onCancel:e=>{e.preventDefault();exit();}};
		if (!edit) return h('dialog',props,brand(__( 'Image uploaded', 'nana-image-studio' )),h('img',{className:'wa-upload',src:url,alt:name}),h('strong',null,name),
			h('p',null,__( 'Keep the upload as it is or edit it with Gemini.', 'nana-image-studio' )),
			h('footer',null,button(__( 'Keep original', 'nana-image-studio' ),exit),button(title,()=>setEdit(true),'wa-primary',false,'star-filled')));
		return h('dialog',props,
			h('header',null,brand(title),h('div',{className:'wa-actions'},
				button(closeText,exit,'wa-link',!!busy),
				button(selected?.saved?__( 'Saved', 'nana-image-studio' ):__( 'Save as new image', 'nana-image-studio' ),()=>save('copy'),'wa-outline',!!busy||!selected||selected.saved,'plus-alt2'),
				button(__( 'Replace upload', 'nana-image-studio' ),()=>save('replace'),'wa-primary',!!busy||!selected,'saved'))),
			h('div',{className:'wa-work'},
				h('fieldset',{disabled:!!busy},h('small',null,__( 'TOOLS', 'nana-image-studio' )),
					h('div',{className:'wa-tools'},tools.map(([value,glyph,label])=>h('button',{key:value,className:tool===value?'wa-active':'',onClick:()=>changeTool(value),'aria-pressed':tool===value},icon(glyph),label))),
					tool==='erase' && h('p',null,__( 'Drag on the original to mark a region or describe the object.', 'nana-image-studio' )),
					tool==='crop' ? h(wp.element.Fragment,null,choices(true),
						cropping && area && h('p',null,area.width+' × '+area.height+' px · '+__( 'Drag to move or resize from a corner.', 'nana-image-studio' )),
						selected ? button(__( 'Crop again', 'nana-image-studio' ),()=>{setIndex(-1);setZoom(1);setMsg([]);},'wa-outline') :
						h('div',{className:'wa-actions'},
							button(__( 'Apply crop', 'nana-image-studio' ),generate,'wa-primary',!area),
							button(__( 'Cancel', 'nana-image-studio' ),()=>{setRect(null);changeTool('scene');},'wa-link'))
					) : h(wp.element.Fragment,null,
					tool==='up' && choices(false),
					tool==='up' && c.sizes.length===1 && h('p',null,__( 'Choose another model in settings for 2K and 4K.', 'nana-image-studio' )),
					h('hr'),tool!=='up' && input(__( 'Prompt library', 'nana-image-studio' ),{value:preset,onChange:e=>{const n=Number(e.target.value);setPreset(n);setTool('scene');setPrompt(c.prompts[n][1]);}},'select',options(c.prompts.map(([label],i)=>[i,label+(i===c.default?' ★':'')]))),
					input(__( 'Editing instructions', 'nana-image-studio' ),{value:prompt,maxLength:3500,rows:5,onChange:e=>setPrompt(e.target.value)},'textarea'),
					c.strip && h('p',null,__( 'Image metadata is removed before sending.', 'nana-image-studio' )),
					h('p',null,__( 'Generation sends the original and instructions to Google Gemini. Charges may apply.', 'nana-image-studio' )),
					!c.allowed && h('p',null,__( 'Ask your administrator for access to AI editing.', 'nana-image-studio' )),
					c.allowed && !c.source && h('p',null,h('a',{href:c.url||undefined,target:'_blank'},__( 'Gemini key required', 'nana-image-studio' ))),
					button(busy==='generate'?__( 'Generating…', 'nana-image-studio' ):__( 'Generate image', 'nana-image-studio' ),generate,'wa-primary',!prompt.trim()||!c.source,'star-filled'),
					h('p',null,c.models[c.model])),status(...msg)),
				h('div',{className:'wa-canvas'},
					h('div',{className:'wa-line'},h('strong',null,selected?('#'+(index+1)+' · '+selected.size):name),
						h('div',{className:'wa-actions'},button('−',()=>setZoom(Math.max(0.5,zoom-0.25)),'',zoom<=0.5),button(Math.round(zoom*100)+'%',()=>setZoom(1)),button('+',()=>setZoom(Math.min(3,zoom+0.25)),'',zoom>=3))),
					h('div',{className:'wa-stage'},h('div',{className:'wa-frame',style:{transform:'scale('+zoom+')'},...(drawing?{
						onPointerDown:e=>{start.current=point(e);setRegion(null);e.currentTarget.setPointerCapture(e.pointerId);},
						onPointerMove:draw,onPointerUp:e=>{draw(e);start.current=null;},onPointerCancel:()=>{start.current=null;}
					}:{})},h('img',{src:selected?.url||url,alt:name,draggable:false,onLoad:e=>{if(!selected)setSource({w:e.target.naturalWidth,h:e.target.naturalHeight});},className:drawing?'wa-draw':''}),
					cropping && frame && cropOverlay(),
					drawing && region && h('i',{style:{left:region[0]+'%',top:region[1]+'%',width:region[2]+'%',height:region[3]+'%'}}))),
					h('div',{className:'wa-strip'},[{url},...images].map((img,i)=>h('button',{key:i,disabled:!!busy,className:i===index+1?'wa-selected':'',onClick:()=>{setIndex(i-1);setZoom(1);setMsg([]);}},h('img',{src:img.url,alt:''}),i?('#'+i+(img.saved?' ✓':'')):__( 'Original', 'nana-image-studio' )))),
					h('div',{className:'wa-line','aria-live':'polite'},busy?__( 'Processing…', 'nana-image-studio' ):__( 'This session', 'nana-image-studio' ),
						h('span',null,(tokens===null?'—':tokens)+' token'+(c.rate>0?' · ≈ $'+(images.filter(img=>!img.local).length*c.rate).toFixed(3):''))))));
	}

	const seen = new Set(), queue = [];
	let active = false;
	function showNext() {
		if (active || !queue.length) return;
		active=true;
		const host=document.body.appendChild(document.createElement('div'));
		const root=createRoot(host);
		const item=queue.shift();
		const finish=()=>{root.unmount();host.remove();active=false;item.trigger?.focus();showNext();};
		root.render(h(Studio,{item,finish}));
	}
	async function uploaded(value) {
		const id=Number(value);
		if (!id || seen.has(id)) return;
		seen.add(id);
		try {
			queue.push({id,...await call('open',{id})});
			showNext();
		} catch { /* Other file types and unsupported upload sources stay in WordPress. */ }
	}
	// WordPress replaces the details panel when navigating with its arrow keys.
	function addLibraryAction(edit) {
		const panel = edit.closest('.attachment-details');
		if (!panel || edit.nextElementSibling?.classList.contains('wpnana-edit')) return;
		const link = panel.querySelector('a[href*="post.php?post="]');
		const id = Number(link && new URL(link.href).searchParams.get('post'));
		if (!id) return;
		const model = wp.media?.attachment?.(id);
		const mime = model?.get('mime');
		if (mime && !['image/jpeg','image/png','image/webp'].includes(mime)) return;
		const action = document.createElement('button');
		action.type = 'button';
		action.className = 'button wpnana-edit';
		const logo = document.createElement('img');
		logo.src = c.icon;
		logo.alt = '';
		action.append(logo, __( 'Edit with AI', 'nana-image-studio' ));
		action.onclick = async e => {
			e.preventDefault();
			e.stopPropagation();
			if (active || action.disabled) return;
			action.disabled = true;
			try {
				const item = await call('library',{id});
				if (!action.isConnected) {
					call('close',{id,session:item.session}).catch(()=>{});
					return;
				}
				queue.push({...item,id,library:true,trigger:action});
				showNext();
			} catch (err) { window.alert(err.message); }
			finally { action.disabled = false; }
		};
		edit.after(action);
	}
	function observeDetails() {
		const selector = '.attachment-actions button.edit-attachment, .attachment-details a.edit-attachment';
		function scan(node) {
			if (node.nodeType !== 1) return;
			if (node.matches(selector)) addLibraryAction(node);
			node.querySelectorAll(selector).forEach(addLibraryAction);
		}
		scan(document.body);
		new MutationObserver(records=>{
			for (const record of records) record.addedNodes.forEach(scan);
		}).observe(document.body,{childList:true,subtree:true});
	}


	function listen() {
		observeDetails();
		wp.Uploader?.queue?.on('change:uploading',(file,loading)=>{if (!loading) uploaded(file.id);});
		if (typeof window.uploadSuccess==='function') {
			const original=window.uploadSuccess;
			window.uploadSuccess=function(file,response) {
				const result=original.apply(this,arguments);
				uploaded(response);
				return result;
			};
		}
	}
	if (document.readyState==='loading') document.addEventListener('DOMContentLoaded',listen);
	else listen();
	wp.apiFetch?.use(async (request,next)=>{
		const result=await next(request);
		if (request.method?.toUpperCase()==='POST' && /wp\/v2\/media\/?(?:\?|$)/.test(request.path||request.url||'')) uploaded(result?.id);
		return result;
	});
})();
