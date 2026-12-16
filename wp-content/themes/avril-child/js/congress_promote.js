const css_bg = {
    mode: {
        soft: [
            {v:10, h:15, r:255, g:165, b:70, a:.25, ar:50},
            {v:85, h:15, r:80, g:200, b:130, a:.22, ar:50},
            {v:15, h:85, r:170, g:120, b:230, a:.22, ar:50},
            {v:90, h:85, r:80, g:150, b:255, a:.22, ar:50}
        ],
        sunlight: [
            {v:35, h:5, r:255, g:248, b:220, a:.30, ar:55},
            {v:5, h:15, r:255, g:205, b:145, a:.12, ar:55},
            {v:85, h:15, r:165, g:230, b:185, a:.10, ar:55},
            {v:15, h:85, r:205, g:180, b:245, a:.09, ar:55},
            {v:90, h:85, r:165, g:205, b:250, a:.11, ar:55}
        ],
        light: [
            {v:30, h:0, r:255, g:245, b:225, a:.10, ar:60},
            {v:100, h:20, r:205, g:240, b:215, a:.07, ar:55},
            {v:0, h:100, r:225, g:215, b:245, a:.07, ar:55},
            {v:100, h:100, r:210, g:230, b:255, a:.08, ar:55}
        ]
    },
    radial(type) {
        return this.mode[type].map(({v, h, r, g, b, a, ar})=>`radial-gradient(ellipse at ${v}% ${h}%, rgba(${r}, ${g}, ${b}, ${a}), transparent ${ar}%)`).join(', ');
    },
    background(type, r, g, b, a) {
        return `${css_bg.radial(type)}, rgba(${r}, ${g}, ${b}, ${a})`;
    }
};
function isMob() {
    const { clientWidth, clientHeight } = document.documentElement;
    return clientHeight >= clientWidth;
}
const promote = {
    materials : {
        tg_group: 'https://t.me/+ncvykemkmQNmMjkx',
        vote_box: '/wp-content/uploads/2026/12/congress_vote.png',
        focus_congress: '/wp-content/uploads/2026/12/promote_focus_congress.png',
        founding_date: '/wp-content/uploads/2026/12/promote_founding_date.jpg',
        dont_wait: '/wp-content/uploads/2026/12/promote_dont_wait.jpg',
        register_future: '/wp-content/uploads/2026/12/promote_register_future.jpg',
        down_chevron_blue: '/wp-content/uploads/2026/12/promote_down_chevron_blue.png',
        left_chevron_blue: '/wp-content/uploads/2026/12/promote_left_chevron_blue.png',
        step : [
            {
                title: '你这一生，\n投过真正属于自己的一票吗？',
                items: ['你不能选择国家领导人','你不能让当权者下台。','你无法决定公共政策。'],
                emoji: 'cannot',
                meta: {
                    caption: '“人民当家作主”',
                    description: '却没有真正属于人民的投票。\n中国议会想做的事情很明确: 让中国人第一次真正拥有选票、参与政治、决定未来中国该怎么走。'
                }
            },
            {
                title: '什么是中国议会？',
                description: '中国议会(临时)由海外民主人士发起，以未来中国民主转型为目标，目前已有来自美、加、英、澳、日及东南亚多国和地区的民主人士参与推动。\n它不是传统党派，而是一个允许不同政治理念、党派组织与独立人士共同参与、共同讨论公共事务的公共政治平台。',
                image: '/wp-content/uploads/2026/12/chinacongress_transparent.png_500.png'
            },
            {
                title: '为什么要参与中国议会？',
                meta: {
                    description: '因为民主不会从天而降。那些真正自由的国家，都曾经有人迈出第一步。\n中共长期统治中国，不仅依靠暴力，更依靠长期的思想控制，让很多人相信： “普通人无法改变政治。”',
                    caption: '但改变,恰恰从普通人开始。'
                },
                title_sec: '当越来越多人开始意识到，普通人也:',
                items: ['可以投票','可以竞选','可以反对','可以参与政治'],
                emoji: 'allowed',
                bottom: '中共长期统治下的中国社会，就已经开始发生改变。'
            },
            {
                title: '谁可以注册选民？',
                description: '只要你支持中国走向自由民主、认可中国议会(临时)宗旨、年满16周岁，无论身在海外还是中国大陆，都可以注册成为选民。',
                image: '/wp-content/uploads/2026/12/promote_register_future.jpg'
            },
            {
                title: '如何注册选民？',
                description: '海外院面向身处海外的华人，采用实名注册，注册需要填写邀请码。邀请码可联系各选区召集人、筹备委员会成员或已注册选民获取。\n大陆院面向身处中国大陆的参与者，无需邀请码，并支持匿名参与注册。',
                register: [
                    { text: '海外院注册入口', url: 'https://reg.chinacongress.net', img: '/wp-content/uploads/2026/12/promote_qrcode_reg_chinacongress_net.png'},
                    { text: '大陆院注册入口', url: 'https://reg.congresscenter.org', img: '/wp-content/uploads/2026/12/promote_qrcode_reg_congresscenter_org.png'}
                ]
            },
            {
                title: '注册后，你会得到什么？',
                meta: {
                    description: '注册完成后，你将成为中国议会(临时)创始选民，并获得《创始选民证》。',
                    caption: '你将拥有:',
                    list:['选举及参选议员的权利', '参与公投的权利', '要求议会提供服务的权利']
                },
                bottom: '对于很多中国人来说，这可能是人生第一次真正拥有属于自己的选票。'
            },
            {
                title: '关于我们',
                description: '2025年12月,王丹、陈闯创、耿冠军于美国发起“中国议会(临时)”项目,致力于建立属于中国人民的民主议会制度,推动中国迈向自由、民主与宪政。\n2026年1月,中国议会(临时)筹备委员会于洛杉矶正式成立。筹委会主要负责首届选民登记、议会选举及制度建设。\n未来议会将分为海外院和大陆院。目前已设立美、加、澳、英、日等多个海外选区召集人。',
                about: {
                    image: '/wp-content/uploads/2026/12/promote_founding_date.jpg',
                    caption: '公元2026年1月1日\n筹备委员会成立公告',
                    url: '/archives/1434',
                    menu: [
                        {title: '中国议会发展大事记（第一版）', items:[
                            { label:'网页', url:'/archives/3308', tips:'' },
                            { label:'视频', url:'https://youtu.be/kaDT0j2uV4g?si=_PPN8662-7WO7wY7' }
                        ]},
                        {title: '中国议会（临时）筹备委员会工作分工', items:[
                            { label:'委员名单', url:'/archives/214#preparatory_committee', tips:'' },
                            { label:'选区召集&顾问名单', url:'/archives/214' },
                            { label:'部门负责&副职名单', url:'/archives/214' }
                        ]},
                        {title: '章程方案', items:[
                            { label:'中国议会筹备委员会十三个月行动方案\n', url:'/archives/1954', tips:'' },
                            { label:'中国(临时)议会筹备委员会章程(修改版)\n', url:'/archives/1946' },
                            { label:'中国议会（临时）筹备委员会成立公告 | 签字版\n', url:'/archives/1434' },
                            { label:'中国议会方案（第三稿）\n', url:'/archives/301' }
                        ]}
                    ]
                }
            },
            {
                title: '不要永远只做旁观者',
                description: '做参与者参与改变中国的历史从成为创始选民开始',
                image: '/wp-content/uploads/2026/12/promote_dont_wait.jpg'
            }
        ]
    },
    initrd:`
@keyframes promoteMetaSlideLeft { from { opacity: 0; transform: translateX(-120%); } to { opacity: 1; transform: translateX(0); } }
@keyframes promoteMetaSlideRight { from { opacity: 0; transform: translateX(120%); } to { opacity: 1; transform: translateX(0); } }
@keyframes promoteMetaBlurIn { from { filter: blur(50px); transform: scale(2); } to { filter: blur(0); transform: scale(1); } }
@keyframes promoteMetaBlurOut { from { opacity: 1; filter: blur(0px); } to { opacity: 0; filter: blur(50px); } }
@keyframes emojiLeft { 0%, 100% { transform: translateY(0%); } 50% { transform: translateX(7px); } }
@keyframes emojiDown { 0%, 100% { transform: translate(-50%, -50%); } 50% { transform: translate(-50%, calc(-50% - 7px)); } }
@keyframes emojiVote { 0%, 100% { transform: translate(0%, -15px); } 50% { transform: translate(0%, -10px); } }
@keyframes tgBreathing { 0%, 100% { transform: scale(1); } 50% { transform: scale(1.09); } }
@keyframes promoteFadeBorderBg { from { border: 1px solid transparent; background: transparent; } to { border: 1px solid; border-color: white rgb(242, 242, 242) rgb(242, 242, 242) white; background: linear-gradient(15deg, rgba(255, 255, 255, 0.2) 0%, rgb(244, 230, 252) 100%); } }
@keyframes promoteTextAppear { from { opacity: 0; transform: translateY(15px); filter: blur(8px); } to { opacity: 1; transform: translateY(0); filter: blur(0); } }
@keyframes promoteMetaFadeIn { from { opacity: 0; } to { opacity: 1; } }
@keyframes typing { to { -webkit-clip-path: inset(0 0 0 0); clip-path: inset(0 0 0 0); } }
#congress_promote .cannot::before { content: ''; display: inline-block; width: ${isMob()?16:28}px; height: ${isMob()?16:28}px; margin: auto ${isMob()?10:15}px auto 0px; background: url('/wp-content/uploads/2026/12/promote_red_cancel.png') center / contain no-repeat; vertical-align: middle; }
#congress_promote .allowed::before { content: ''; display: inline-block; width: ${isMob()?16:28}px; height: ${isMob()?16:28}px; margin: auto ${isMob()?10:15}px auto 0px; background: url('/wp-content/uploads/2026/12/promote_green_check.png') center / contain no-repeat; vertical-align: middle; }
#congress_promote .duration { visibility: hidden; position: absolute; top: 0px; right: 0px; border-left: 1px solid rgb(131, 5, 181); border-bottom: 1px solid rgb(131, 5, 181); border-radius: 0px 4px 0px 8px; background: linear-gradient(195deg, rgb(14, 4, 196) 0%, rgb(131, 5, 181) 100%); text-align: right; padding: 3px 5px; color: white; width: 100px; font-size: 16px; white-space: nowrap; user-select: none; }
#congress_promote .text_typing { text-indent: 2em; color: rgb(0, 25, 100); user-select: none; box-sizing: border-box; text-overflow: ellipsis; padding: 5px; font-size: 14px; line-height: 15px; font-weight: 300; margin: 5px 20px; border-radius: 6px; border-width: 1px; border-style: solid; border-color: white rgb(242, 242, 242) rgb(242, 242, 242) white; border-image: none; background: linear-gradient(15deg, rgba(255, 255, 255, 0.2) 0%, rgb(244, 230, 252) 100%); }
#congress_promote .about_text_title { border: 1px solid; border-color: white rgb(242, 242, 242) rgb(242, 242, 242) white; background: linear-gradient(45deg, rgba(255, 255, 255, 0.95) 0%, rgb(234, 207, 250) 100%); border-radius: 6px; margin-bottom: 5px; padding: 8px; user-select: none; display: block; white-space: pre-line; color: rgb(0, 0, 0); font-size: ${isMob()?13:18}px; line-height: 1.2; font-weight: 600; }
#congress_promote .about_text_title a { padding: 5px; user-select: none; color: rgb(100, 100, 100); font-size: ${isMob()?13:16}px; line-height: 1.2; font-weight: 300; }
#congress_promote .voteBackground { position: absolute; left: 50%; transform: translateX(-50%); height: 90px; width: 60%; display: inline-block; background-image: linear-gradient(transparent 0px, white 35px, white calc(100% - 35px), transparent 100%), linear-gradient(to right, transparent 0px, white 35px, white calc(100% - 35px), transparent 100%); -webkit-mask-image: linear-gradient(transparent 0px, white 35px, white calc(100% - 35px), transparent 100%), linear-gradient(to right, transparent 0px, white 35px, white calc(100% - 35px), transparent 100%); -webkit-mask-composite: source-in; mask-image: linear-gradient(transparent 0px, white 35px, white calc(100% - 35px), transparent 100%), linear-gradient(to right, transparent 0px, white 35px, white calc(100% - 35px), transparent 100%); mask-composite: intersect; }
#congress_promote .voteText { background-image: inherit; background-clip: text; -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
#congress_promote a { color: blue !important; text-decoration: none !important; display: inline-block !important; white-space: pre-line !important; -webkit-transition: -webkit-transform 1s cubic-bezier(.18, .89, .32, 1.35) !important; transition: transform 1s cubic-bezier(.18, .89, .32, 1.35) !important; }
#congress_promote a:focus, #congress_promote a:active { color: blue !important; }
#congress_promote a:hover { color: blue !important; -webkit-transform: scale(1.08); transform: scale(1.08); }

#congress_promote .duration span {
    cursor: pointer; color: white !important; text-decoration: none !important; display: inline-block !important; white-space: pre-line !important;
}
#congress_promote .duration span:focus, #congress_promote .duration span:active { color: rgb(236, 252, 187) !important; }
#congress_promote .duration span:hover { color: rgb(202, 252, 48) !important; -webkit-transform: none !important;  }
    `,
    frame: null,
    progess: { execute:null, done:false, onBroad: null, waitTime: null, finish: null },
    timers: new Map(),
    config: { onscr:false, index:0, mob:false, scroll:0, scrollAct:false, focus:false, render:false },
    tip: {
        tool: null,
        initrd(element) {
            Object.assign(element.style, { position:'absolute', padding:'8px 14px', borderRadius:'6px', background:'rgba(0, 25, 100, .9)', color:'white', fontSize:'14px', lineHeight:'1.6', opacity:'0', transition:'opacity .3s ease, transform .3s ease', transform:'translateY(-5px)', zIndex:'1000', whiteSpace:'pre-line', userSelect:'none', pointerEvents:'none' });
            this.tool = element;
        },
        load(element, tips) {
            this.tool.innerHTML = tips;
            const { left, bottom, width } = element.getBoundingClientRect(), offset_tip = this.tool.getBoundingClientRect().width / 2;
            let pos_top = window.scrollY + bottom + 8, pos_left = (window.scrollX + left + (width / 2)) - offset_tip;
            if(pos_left <= 0) pos_left = 0;
            return { top:`${pos_top}px`, left:`${pos_left}px` };
        },
        clean() {
            this.tool.replaceChildren();
            return {};
        },
        setEvent(element, execute, tips) {
            element.addEventListener('mouseenter', (event) => Object.assign(this.tool.style, { opacity:'1', visibility:'visible', transform:'translateY(0)', ...this.load(event.currentTarget, tips)}));
            element.addEventListener('mouseleave', () => Object.assign(this.tool.style, { opacity:'0', visibility:'hidden', transform:'translateY(-10px)', ...this.clean()}));
            if (!promote.has(execute)) return;
            element.addEventListener("click", event=> execute());
        }
    },
	getID(id) { return document.getElementById(id); },
	createTag(tags) { return document.createElement(tags); },
	has(item) { return item !== null && item !== undefined && item !== ''; },
	create(tag, element, className = '', style = {}, html = '') { const elm = promote.createTag(tag); Object.assign(elm.style, style||{}); if (className!=null&&className!=='') elm.className=className; if(html!=='') elm.innerHTML=html;  element.appendChild(elm); return elm; },
	build(tag, element, style, html) { const elm = promote.createTag(tag); Object.assign(elm.style, style); elm.innerHTML = html; element.appendChild(elm); return elm; },
	exec(delay, callback) {
        const timer = setTimeout(()=>{ promote.timers.delete(timer); callback(); }, delay);
        promote.timers.set(timer, timer);
    },
    destroyAll() { for (const timer of promote.timers.values()) { clearTimeout(timer); }; promote.timers.clear(); },
	addElement(elements, element, style, items, line, self, execute, speed, delay) {
        let index = 0;
        const chars = [...items[line]], write = ()=>{
            if (index >= chars.length) {
                if (line < items.length - 1) promote.exec(speed, ()=>self(elements, items, line + 1, style, execute));
                else if (line == items.length - 1) promote.exec(delay, ()=>execute());
                return;
            }; element.append(chars[index++]);
            promote.exec(speed, write);
        }; write();
	},
	setTitle(elements, items, line, style, execute) {
        const element = promote.build('div', elements, { margin:'0px 20px', width:'auto', fontSize:`${promote.ifMob(20,40)}px`, fontWeight:'1000', whiteSpace:'pre-line', lineHeight:'1.5'}, '');
        if (promote.config.index>=1 && promote.config.index<=5) element.append(String(promote.config.index).padStart(2, '0') + ' | ');
        promote.addElement(elements, element, style, items, line, promote.setTitle, execute, 180, 1000);
    },
	addTitle(elements, step, execute) { promote.setTitle(promote.create('div', elements, null, {margin:`${promote.ifMob(20,40)}px 0px ${promote.ifMob(10,20)}px 0px`}), step.split(/[\n]/), 0, {}, execute); },
    setTyping(elements, items, line, style, execute) {
        const element = promote.build('div', elements, { textIndent:'2em', color:'rgb(0, 25, 100)', userSelect: 'none', boxSizing: 'border-box', textOverflow: 'ellipsis', ...style }, '');
        promote.addElement(elements, element, style, items, line, promote.setTyping, execute, 90, 1000);
    },
    addTyping(elements, step, style, execute) { promote.setTyping(elements, step.split(/[\n]/), 0, style, execute); },
    setItems(board, option, line, step) {
       const opt_items = promote.build('div', option, { margin:`${promote.ifMob('5px 50px','5px 50px')}`, width:'auto', fontSize:`${promote.ifMob(14,25)}px`, fontWeight:'1000', color:'rgb(0, 25, 100)', opacity: '0', userSelect: 'none', boxSizing: 'border-box', textOverflow: 'ellipsis', animation: 'promoteTextAppear 0.8s ease-out both' }, step.items[line]);
       opt_items.classList.add(step.emoji);
       opt_items.addEventListener('animationend', function(event) {
            if (event.animationName!=='promoteTextAppear') return;
            if (line < step.items.length -1) promote.exec(300, ()=>promote.setItems(board, option, line + 1, step));
            else if (line == step.items.length - 1) promote.exec(100, ()=>promote.runtime('meta', board, step));
        });
    },
    setMeta(board, step, execute) {
       const meta = promote.build('div', board, { margin:`${promote.ifMob('15px 30px','25px 30px')}`, padding:`${promote.ifMob(8, 10)}px`, width:'auto', borderRadius: '6px', border:'1px solid transparent', background:'transparent' }, '');
       const caption = promote.build('div', meta, { display:'inline-block', fontSize:`${promote.ifMob(14,24)}px`, fontWeight:'800', padding:`${promote.ifMob('3px 15px','5px 15px')}`, background:'blue', color:'white', borderRadius: '4px', userSelect: 'none', boxSizing: 'border-box', textOverflow: 'ellipsis', animation:'promoteMetaFadeIn 1.5s ease-out forwards' }, step.meta.caption);
       caption.addEventListener('animationend', function(event) {
            if (event.animationName!=='promoteMetaFadeIn') return;
            promote.exec(500, ()=>{
                meta.style.animation = 'promoteFadeBorderBg 1s ease forwards';
                caption.style.marginBottom = `${promote.ifMob(10, 20)}px`;
                promote.addTyping(meta, step.meta.description, { padding:`${promote.ifMob(5, 10)}px`, fontSize:`${promote.ifMob(14,18)}px`, lineHeight:`${promote.ifMob(15,25)}px`, fontWeight:'300' }, execute);
            });
       });
    },
    setCaption(board, words, execute, style = { margin:`${promote.ifMob('5px 20px','10px 20px')}`, padding:`${promote.ifMob('3px 15px','5px 15px')}` }) {
       const caption = promote.build('div', board, { display:'inline-block', fontSize:`${promote.ifMob(14,24)}px`, fontWeight:'800', background:'blue', color:'white', borderRadius: '4px', userSelect: 'none', boxSizing: 'border-box', textOverflow: 'ellipsis', animation:'promoteMetaFadeIn 1.5s ease-out forwards', ...style }, words);
       caption.addEventListener('animationend', function(event) {
            if (event.animationName!=='promoteMetaFadeIn') return;
            promote.exec(500, ()=>execute());
       });
    },
    setListItems(board, list, line, execute) {
       const list_items = promote.build('div', board, { margin:`${promote.ifMob('3px 50px','5px 50px')}`, width:'auto', fontSize:`${promote.ifMob(14,20)}px`, fontWeight:'800', color:'rgb(0, 25, 100)', opacity: '0', userSelect: 'none', boxSizing: 'border-box', textOverflow: 'ellipsis', animation: 'promoteTextAppear 0.8s ease-out both' }, '⬤&nbsp&nbsp'+list[line]);
       if (line == 0) list_items.style.marginTop = `${promote.ifMob(15,30)}px`;
       else if (line == list.length - 1) list_items.style.marginBottom = `${promote.ifMob(15,30)}px`;
       list_items.addEventListener('animationend', function(event) {
            if (event.animationName!=='promoteTextAppear') return;
            if (line < list.length -1) promote.exec(300, ()=>promote.setListItems(board, list, line + 1, execute));
            else if (line == list.length - 1) promote.exec(300, ()=>{
                Object.assign(board.style, { border:'1px solid', borderColor: 'white rgb(242, 242, 242) rgb(242, 242, 242) white', background: 'linear-gradient(15deg, rgba(255, 255, 255, 0.2) 0%, rgb(244, 230, 252) 100%)' });
                board.style.animation = 'promoteFadeBorderBg 1s ease forwards';
                execute();
            });
       });
    },
    setList(board, step, execute) {
        const list = promote.build('div', board, { margin:`${promote.ifMob('10px 20px 0px 20px','50px 20px 0px 20px')}`, display:'block', fontSize:`${promote.ifMob(14,18)}px`, fontWeight:'300', padding:'5px', border:'1px solid transparent', background:'transparent', borderRadius:'6px'  }, '');
        promote.setCaption(list, step.meta.caption, ()=>promote.setListItems(list, step.meta.list, 0, ()=>promote.addTyping(list, step.bottom, { textIndent:'1em', padding:`${promote.ifMob('5px 10px 8px 10px','10px 10px 30px 10px')}`, fontSize:`${promote.ifMob(14,18)}px`, lineHeight:`${promote.ifMob(15,25)}px`, fontWeight:'300' }, execute)), { margin:'5px', padding:'5px 20px' });
    },
    addBorder(board, item, execute) {
        promote.addTyping(promote.create('div', board, 'text_typing'), item, { padding:`${promote.ifMob(5, 10)}px`, fontSize:`${promote.ifMob(14,18)}px`, lineHeight:`${promote.ifMob(15,25)}px`, fontWeight:'300' }, execute);
    },
    addRegister(board, item, execute) {
       let dir = false;
       const register = promote.build('div', board, { display:'flex', flexDirection:'row', gap:'15px', margin:'20px 30px' }, '');
        item.forEach(({text, url, img}) => {
            const mode = promote.build('div', register, { display:'block', width:'auto', flex:'1', textAlign:'center', color:'rgb(0, 25, 100)', fontSize:`${promote.ifMob(14,20)}px`, fontWeight:'800', textDecoration:'none', boxSizing:'border-box', opacity:'0', animation:`promoteMetaSlide${dir?'Right':'Left'} 1s ease forwards` }, '');
            const image = promote.build('img', mode, { margin:'10px auto', display:'block', width:'60%', background:'rgba(255, 255, 255, 0.9)', borderRadius:'6px' }, '');
            image.src = img;
            this.tip.setEvent(image, ()=>window.open(url, '_blank'), `二维码： ${text}\nURL: ${url}`);
            const uframe = this.build('div', mode, { display:'inline-block', verticalAlign:'middle', lineHeight:'0' }, '');
            const uimg = this.build('img', uframe, {display:'inline-block', verticalAlign:'middle', marginRight:'10px', width:'30px', height:'30px', animation:'emojiLeft 1.2s ease-in-out infinite' }, '').src=promote.materials.left_chevron_blue;
            const link = promote.build('a', uframe, {}, text);
            Object.assign(link, { href:url, target:'_blank', rel: 'noopener noreferrer' });
            this.tip.setEvent(link, null, `链接： ${text}\nURL: ${url}`);
            mode.addEventListener('animationend', function(event) {
                if (event.animationName==='promoteMetaSlideLeft' || event.animationName==='promoteMetaSlideRight') { promote.exec(10000, ()=>{
                    if (promote.config.focus) execute();
                    else mode.style.animation = 'promoteMetaBlurOut 1s ease forwards';
                }); return; }
                if (event.animationName!=='promoteMetaBlurOut') return;
                execute();
            });
            dir = true;
        });
    },
    setImage(board, item, animationName, sytle = { width:'80%', height:'auto' }, maxHeight = 0, execute) {
        const img = promote.build('img', board, { margin:'20px auto', borderRadius:'8px', userSelect:'none', animation:`${animationName} 3s ease-out forwards`, ...sytle }, ''), bufImg = new Image();
        let completed = false, animationTimer = null;
        const finish = ()=>{
            if (completed) return;
            completed = true;
            clearTimeout(animationTimer);
            promote.exec(3000, ()=>{ if (typeof execute === 'function') execute(); });
        };
        bufImg.onload = function() {
            const bscr = board.getBoundingClientRect(), isBoard = (board.parentElement.getBoundingClientRect().width-bscr.width)>40, avail = img.getBoundingClientRect(), max = { width:isBoard?bscr.width:bscr.width-40, height:promote.frame.offsetHeight-promote.lastAt(board)-90 }, scale = { v:max.width/bufImg.naturalWidth, h:max.height/bufImg.naturalHeight }, ratio = Math.min(scale.v, scale.h, 1), size = { width:bufImg.naturalWidth*ratio, height:bufImg.naturalHeight*ratio };
            Object.assign(img.style, { width:`${size.width}px`, height:`${size.height}px` });
            if (isBoard) img.style.margin='0px';
            else if (maxHeight >= size.height) img.style.margin=`${(maxHeight-size.height)/2}px auto`;
            img.src = bufImg.src;
            if (item.caption != null) {
                const link = promote.build('a', board, { padding:'5px 0px', userSelect:'none', display:'inline-block', textAlign:'center', whiteSpace:'pre-line', color:'rgb(100, 100, 100)', fontSize:`${promote.ifMob(12,15)}px`, lineHeight:'1.2', fontWeight:'300', animation:`${animationName} 3s ease-out forwards`, ...sytle }, item.caption);
                Object.assign(link, { href:item.url != null ? item.url : '', target:'_blank' });
                promote.tip.setEvent(link, null, `链接： ${item.caption}\nURL: ${item.url != null ? item.url : ''}`);
            }
            const animationEnd = function(event) {
                if (event.target!==img || event.animationName!==animationName) return;
                img.removeEventListener('animationend', animationEnd);
                img.removeEventListener('webkitAnimationEnd', animationEnd);
                finish();
            };
            img.addEventListener('animationend', animationEnd);
            img.addEventListener('webkitAnimationEnd', animationEnd);
            animationTimer = setTimeout(finish, 3500);
        };
        bufImg.onerror = function() { if (!completed) { completed = true; if (typeof execute === 'function') execute(); } };
        bufImg.src = item.image != null ? item.image : '';
    },
    addAbout(board, item, execute) {
       const about = promote.build('div', board, { display:'flex', flexDirection:'row', gap:`${promote.ifMob(5,8)}px`, margin:'20px' }, '');
       const cssDislay = { display:'block', textAlign:'left', fontSize:`${promote.ifMob(14,20)}px`, fontWeight:'800', boxSizing:'border-box', opacity:'1' };
       const mode = { left: promote.create('div', about, null, {display:'inline-block', width:'35%',...cssDislay}), right: promote.create('div', about, null, {display:'inline-block', flex:'1', width:'auto',...cssDislay}) };
       promote.setImage(mode.left, item, 'promoteMetaFadeIn', {width:'100%', height:'auto'}, 0, null);
       if(promote.has(item.menu)) Object.entries(item.menu).forEach(([key, index]) => {
            const { title, items } = index, div = promote.create('div', mode.right, 'about_text_title', null, title+'\n');
            Object.entries(items).forEach(([num, values]) => {
                const { label, url, tips } = values, link = promote.create('a', div, null, null, label);
                Object.assign(link, { href:url, target:'_blank' });
                this.tip.setEvent(link, null, `链接： ${label}\nURL: ${url}`);
            });
       }); promote.exec(50, ()=>execute());
    },
    end(board, timeout = 3000) {
        if ((promote.frame.offsetHeight-promote.lastAt(board)-90) < 0) {
            const start = board.scrollTop, startTime = performance.now(), scroll = now => {
                const p = Math.min((now - startTime) / 4000, 1);
                board.scrollTop = start + (board.scrollHeight - board.clientHeight - start) * p;
                if (p < 1) requestAnimationFrame(scroll);
                else { Object.assign(promote.config, {scroll:0, focus:false, scrollAct:false, render: true}); promote.next(board, timeout); }
            };
            requestAnimationFrame(scroll);
        } else promote.next(board, timeout);
    },
    next(board, timeout = 3000) {
        (()=>{
            if (!promote.config.scrollAct && promote.config.focus) { promote.addProgess(15, ()=>promote.next(board, 1)); return; }
            promote.config.render = false;
            promote.exec(timeout, ()=>Object.assign(board.style, {transition:'transform 0.8s ease', transform: 'translateY(-100%)'}));
        })();
    },
    addProgess(timeout, execute) {
        promote.progess.done = false;
        let remaining = Math.max(0, Math.ceil(timeout * 1000));
        promote.progess.finish = () => {
            if (promote.progess.done) return;
            promote.progess.done = true;
            clearTimeout( promote.progess.execute);
            if (typeof execute === 'function') {
                promote.progess.onBroad.style.visibility = 'hidden';
                promote.progess.finish = null;
                Object.assign(promote.config, {scroll:0, focus:false});
                execute();
            }
        };
        promote.progess.onBroad.style.visibility = 'visible';
        const tick = () => {
            promote.progess.waitTime.textContent = String(parseInt(remaining/1000));
            if (remaining <= 0) return promote.progess.finish();
            remaining -= 1000;
             promote.progess.execute = setTimeout(tick, 1000);
        }; tick();
    },
    lastAt(board) {
        const last = board.lastElementChild;
        return last.getBoundingClientRect().bottom - board.getBoundingClientRect().top - board.clientTop + board.scrollTop + parseFloat(getComputedStyle(last).marginBottom||0);
    },
    runtime(type, board, step) {
        promote.config.render = true;
        if (type === 'initrd' || type === 'next') {
            const path = promote.build('div', board, { marginTop:'10px', width:'100%', textAlign: 'left', backgroundImage: 'linear-gradient(175deg, rgb(0, 0, 65) 0%, rgb(0, 35, 130) 30%, rgb(0, 160, 255) 50%, rgb(0, 35, 130) 70%, rgb(0, 0, 65) 100%)', backgroundClip: 'text', WebkitBackgroundClip: 'text', WebkitTextFillColor: 'transparent', userSelect: 'none', boxSizing: 'border-box', textOverflow: 'ellipsis', transition: 'transform .45s cubic-bezier(0.34, 1.56, 0.64, 1)' }, '');
            if (promote.has(step.items)) {
                for (const [name, values] of Object.entries(step)) {
                    if (name==='title') continue;
                    if (name==='items') {
                        const option = promote.build('div', board, { marginTop:'10px', width:'100%', textAlign: 'left' }, '');
                        promote.addTitle(path, step.title, ()=>promote.setItems(board, option, 0, step));
                    } else if (name==='meta') {
                        const description = promote.build('div', board, { marginTop:'10px', color:'rgb(0, 25, 100)', userSelect: 'none', boxSizing: 'border-box', textOverflow: 'ellipsis' }, '');
                        promote.addTitle(path, step.title, ()=>promote.addBorder(description, values.description, ()=>promote.setCaption(board, values.caption, ()=>{
                            promote.addTyping(board, step.title_sec, { textIndent:'1em', padding:`${promote.ifMob(5,10)}px 20px 0px 20px`, fontSize:`${promote.ifMob(14,22)}px`, lineHeight:`${promote.ifMob(15,25)}px`, fontWeight:'1000', color:'rgb(15, 63, 145)' }, ()=>{
                                const option = promote.build('div', board, { margin:'10px', width:'100%', textAlign: 'left' }, '');
                                promote.setItems(board, option, 0, step);
                            });
                        })));
                    }
                    break;
                }
            } else {
                promote.addTitle(path, step.title, ()=>promote.addBorder(board, (step.meta??step).description, ()=>{
                    const maxHeight = promote.frame.offsetHeight - promote.lastAt(board) - 90;
                    if (promote.has(step.meta?.list??null)) promote.setList(board, step, ()=>promote.end(board, 5000));
                    else if (promote.has(step.register)) promote.addRegister(board, step.register, ()=>promote.end(board, 5000));
                    else if (promote.has(step.about)) promote.addAbout(board, step.about, ()=>promote.end(board, 8000));
                    else if (promote.has(step.image)) promote.setImage(board, step, 'promoteMetaFadeIn', null, maxHeight, ()=>promote.end(board, 5000));
                    else promote.end(board, 5000);
                }));
            }
        } else if (type === 'meta') {
            for (const [name, values] of Object.entries(step.meta)) {
                if (name==='caption') return promote.setMeta(board, step, ()=>promote.end(board, 5000));
                else promote.addTyping(board, step.bottom, { margin:'0px', padding:'10px 0px', fontSize:`${promote.ifMob(14,18)}px`, lineHeight:`${promote.ifMob(14,18)}px`, fontWeight:'300', color:'white', background:'blue', animation:'promoteMetaFadeIn 3s ease-out forwards' }, ()=>promote.end(board, 4000));
                break;
            }
        }

    },
    vote_map: [],
    voteEvent(event, num) {
        const element = event.currentTarget;
        if (event.animationName!=='promoteMetaBlurIn') return;
        const ctr = num == 3;
        if (num == Object.entries(this.vote_map).length-1) {
            setTimeout(()=>Object.assign(promote.vote_map[0].style,{ visibility: 'visible', animation:'promoteMetaBlurIn 0.1s ease forwards' }), 3000);
        } else if (ctr) ++num;
        element.style.animation = 'none';
        const next = this.vote_map[++num];
        if (!next) return;
        if (ctr) setTimeout(()=>Object.assign(next.style,{ visibility: 'visible', animation:'promoteMetaBlurIn 0.3s ease forwards' }), 500);
        else requestAnimationFrame(()=>Object.assign(next.style,{ visibility: 'visible', animation:'promoteMetaBlurIn 0.3s ease forwards' }));
    },
    voteAdd(key, num, index, element) {
        if (key === 'center') element.src = promote.materials.vote_box;
        this.vote_map.push(element);
        Object.assign(element.style, { visibility: 'hidden', ...(key === 'center'?{width:'50px', height:'50px'}:{})});
        if (key === 'center') requestAnimationFrame(()=>Object.assign(this.vote_map[num].style,{ visibility: 'visible' }));
        else element.addEventListener('animationend', (event)=>promote.voteEvent(event, num));
    },
    vote_elm(frame) {
        const vote = this.build('div', frame, { position:'absolute', bottom:'10px', textAlign:'center', width:'100%'}, '');
        promote.create('div', vote, 'voteBackground');
        const layer = this.build('div', vote, { position:'relative', display:'inline-block', textAlign:'left', zIndex:'1', height:'90px', lineHeight:'90px', fontSize:`${promote.ifMob(15,25)}px`, fontWeight:'1000', letterSpacing:'5px', whiteSpace:'nowrap', userSelect:'none', WebkitUserSelect:'none' }, '');
        let n = -1, left = 0;
        const canvas = document.createElement('canvas'), ctx = canvas.getContext('2d'), css = getComputedStyle(layer);
        ctx.font = css.font;
        const data = { left:'一人一票', center:'🗳️', right:'改变中国' };
        const spacing = parseFloat(css.letterSpacing) || 0, layerWidth = 25 + Object.entries(data).reduce((sum, [key, item]) => {
            const chars = [...item.matchAll(/\P{M}\p{M}*/gu)].map(m => m[0]);
            return sum + chars.reduce((w, word) => w + ctx.measureText(word).width, 0) + spacing * (chars.length - 1) + (key === 'center' ? 6 : 0);
        }, 0);
        const gradient = `radial-gradient(ellipse at ${layerWidth/2}px 45px, rgb(212, 78, 11) 10%, rgb(127, 18, 163) 40%, rgb(0, 0, 255) 80%)`;
        Object.entries(data).forEach(([key, item]) => {
            const chars = [...item.matchAll(/\P{M}\p{M}*/gu)].map(m => m[0]);
            chars.forEach((word, num) => {
                const width = ctx.measureText(word).width, padding = key === 'center' ? 10 : 0;
                this.voteAdd(key, ++n, num, this.build(key === 'center'?'img':'span', layer, { display:'inline-block', width:`${width}px`, ...(key === 'center' ? { margin:'0px 3px 12px 3px', verticalAlign:'middle' }:{ backgroundImage:gradient, backgroundSize:`${layerWidth}px 90px`, backgroundPosition:`-${left}px 0px`, backgroundRepeat:'no-repeat', backgroundClip:'text', WebkitBackgroundClip:'text', WebkitTextFillColor:'transparent' }) }, word ));
                left += width + padding + spacing;
            });
        }); requestAnimationFrame(()=>{ Object.assign(promote.vote_map[0].style, { visibility: 'visible', animation:'promoteMetaBlurIn 0.1s ease forwards' }); });
    },
    duration(frame) {
        Object.assign(this.progess, { waitTime: this.createTag('span'), onBroad: this.create('div', frame, 'duration', null, '秒 | ') });
        this.progess.onBroad.prepend(this.progess.waitTime);
        this.tip.setEvent(this.create('span', this.progess.onBroad, null, null, '继续'), ()=>{ if(promote.progess.finish != null) promote.progess.finish(); }, '下一页');
    },
    arrow(frame) {
        const tg_group = this.build('img', frame, { position:'absolute', left:'25px', bottom:'10px', width:'40px', height:'40px', cursor: 'pointer', borderRadius: '50%', WebkitTextFillColor:'initial', userSelect:'none', WebkitUserSelect:'none' , animation:'tgBreathing 2s ease-in-out infinite' }, '');
        tg_group.src = promote.materials.focus_congress;
        this.build('img', frame, {position:'absolute', left:'46px', bottom:'35px', width:'30px', height:'30px', animation:'emojiDown 1.2s ease-in-out infinite' }, '').src=promote.materials.down_chevron_blue;
        this.tip.setEvent(tg_group, ()=>window.open(promote.materials.tg_group, '_blank'), '中国议会 Telegram 关注组群\nVisit our Telegram Group');
    },
    copyright(frame) {
        this.build('div', frame, { position:'absolute', right:'10px', bottom:'8px', fontSize:'12px', color:'rgb(100, 100, 100)', whiteSpace:'nowrap', userSelect:'none', WebkitUserSelect:'none' }, 'Copyright © 2026 中国议会. All Rights Reserved.');
    },
    ifMob(mobile, pc) { return promote.config.mob? mobile : pc; },
    debug(event) {
        alert(JSON.stringify({
            type: event.type,
            phase: event.eventPhase,
            trusted: event.isTrusted,
            bubbles: event.bubbles,
            cancelable: event.cancelable,
            defaultPrevented: event.defaultPrevented,
            target: {
                tag: event.target?.tagName,
                id: event.target?.id,
                class: event.target?.className
            },
            currentTarget: {
                tag: event.currentTarget?.tagName,
                id: event.currentTarget?.id,
                class: event.currentTarget?.className
            },
            path: event.composedPath().map(elm =>
                elm.tagName ? `${elm.tagName.toLowerCase()}#${elm.id}.${typeof elm.className === 'string' ? elm.className : ''}` : elm.constructor?.name
            )
        }, null, 2));
    },
    active(board, type) {
        if (promote.config.focus && type === 'enter') return;
        promote.config.focus = type === 'enter';
        if (!promote.config.focus && !promote.config.render) promote.refresh(board);
    },
    refresh(board) {
        promote.destroyAll();
        Object.assign(board.style, { transition:'none', transform: 'translateY(0%)'});
        Object.assign(promote.config, { scroll:0, scrollAct:false, focus:false });
        board.replaceChildren();
        ++promote.config.index;
        if (promote.config.index > promote.materials.step.length - 1) promote.config.index = 0;
        promote.runtime('next', board, promote.materials.step[promote.config.index]);
    },
    start(promote_main) {
        this.config.mob = isMob();
        this.create('style', document.head, null, null, this.initrd);
        Object.assign(promote_main, {display: 'block', margin: '10px -19px', width: 'calc(100% + 38px)', maxWidth: 'none', height:this.ifMob('calc(110%)','auto'), boxSizing: 'border-box'});
        this.frame = this.build('div', promote_main, { position:'relative', boxSizing:'border-box', margin:'0px -19px 0px -19px', width:'calc(100% + 38px)', height:this.ifMob('calc(110%)','auto'), aspectRatio:this.ifMob('1 / 1.3','1 / 1') , flexShrink:0, maxWidth:'none', maxHeight:'auto', borderRadius:'6px', border:'1px solid rgb(131, 5, 181)', background:css_bg.background('soft', 250, 250, 250, 1), backgroundSize:'100% 100%', backgroundRepeat:'no-repeat', backgroundClip:'border-box', display:'flex', flexDirection:'column', alignItems:'left', justifyContent:'flex-start', overflow:'hidden', overflowY:'hidden' }, '');
        this.tip.initrd(this.build('div', document.body, { }, ''));
        const board = this.build('div', this.frame, { width:'100%', height:'100%', overflowY:'auto', overflowX:'hidden', paddingBottom:'90px', boxSizing:'border-box' }, ''), observer = new ResizeObserver(()=>{ promote.config.scrollAct = true; board.style.overflowY = board.scrollHeight > this.frame.clientHeight * 0.9 ? 'auto' : 'hidden'; }); observer.observe(board);
        board.addEventListener('transitionend', function(event) {
            if (event.propertyName !== 'transform' || event.target?.tagName.toLowerCase() === 'a' || promote.config.focus) return;
            requestAnimationFrame(()=>promote.refresh(board));
        });
        board.addEventListener('scroll', ()=>{
            const current = board.scrollTop;
            if (promote.config.scrollAct && current!=promote.config.scroll) promote.active(board, 'enter');
            Object.assign(promote.config, { scroll:current, scrollAct:false });
        });
        promote_main.addEventListener('mouseenter', ()=>promote.active(board, 'enter'));
        promote_main.addEventListener('mouseleave', ()=>promote.active(board, 'leave'));
        this.duration(this.frame);
        this.vote_elm(this.frame);
        this.arrow(this.frame);
        this.copyright(this.frame);
        document.addEventListener('scroll', ()=>{
            const top = promote_main.getBoundingClientRect().top, onscr = top > -promote_main.offsetHeight && top < window.innerHeight;
            (()=>{
                if(promote.config.onscr != onscr && onscr) {
                   promote.destroyAll();
                   board.replaceChildren();
                   Object.assign(promote.config, { index: 0, scroll: 0, scrollAct:false, focus: false, render: false });
                   promote.runtime('initrd', board, promote.materials.step[promote.config.index]);
                }; promote.config.onscr = onscr;
            })();
        });
    }
};
const promote_main = document.querySelector('#page #content #av-primary-content .post-content #congress_promote');
if (promote_main) promote.start(promote_main);
