(function () {
  'use strict';
  const form = document.getElementById('cvForm');
  if (!form) return;
  const sections = {
    education: document.getElementById('educationList'), skills: document.getElementById('skillsList'),
    experience: document.getElementById('experienceList'), projects: document.getElementById('projectsList'),
    certificates: document.getElementById('certificatesList')
  };
  const templates = {
    education: () => ({school:'',major:'',period:'',gpa:''}), skills: () => ({name:'',level:''}),
    experience: () => ({company:'',position:'',period:'',description:''}),
    projects: () => ({name:'',period:'',role:'',description:'',link:'',tech_stack:[]}),
    certificates: () => ({name:'',issuer:'',date:'',credential_id:''})
  };
  let data = window.initialCVData || {personal:{full_name:'',job_title:'',email:'',phone:'',address:'',avatar:''},objective:'',education:[],skills:[],experience:[],projects:[],certificates:[],languages:[]};
  data.personal = data.personal || {}; data.certificates = data.certificates || [];
  const asObject = item => item && typeof item === 'object' && !Array.isArray(item) ? {...item} : {};
  data.education = (Array.isArray(data.education) ? data.education : []).map(asObject);
  data.skills = (Array.isArray(data.skills) ? data.skills : []).map(item =>
    typeof item === 'string' ? {name:item,level:''} : asObject(item)
  );
  data.experience = (Array.isArray(data.experience) ? data.experience : []).map(asObject);
  data.projects = (Array.isArray(data.projects) ? data.projects : []).map(item => {
    const project = asObject(item);
    project.tech_stack = Array.isArray(project.tech_stack) ? project.tech_stack.join(', ') : String(project.tech_stack || '');
    return project;
  });
  data.certificates = data.certificates.map(item => {
    const certificate = asObject(item);
    certificate.issuer = certificate.issuer || certificate.organization || '';
    certificate.date = certificate.date || certificate.year || '';
    delete certificate.organization;
    delete certificate.year;
    return certificate;
  });
  function esc(v){return String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]));}
  function input(label,key,value,type='text'){return `<div class="dynamic-field"><label>${label}</label><input type="${type}" data-key="${key}" value="${esc(value)}"></div>`;}
  function textarea(label,key,value){return `<div class="dynamic-field full"><label>${label}</label><textarea data-key="${key}">${esc(value)}</textarea></div>`;}
  function renderItem(type,item,index){
    const names={education:'Học vấn',skills:'Kỹ năng',experience:'Kinh nghiệm',projects:'Dự án',certificates:'Chứng chỉ'};
    let html=`<div class="dynamic-item" data-index="${index}"><div class="dynamic-head"><strong>${names[type]} #${index+1}</strong><button type="button" class="remove-item">Xóa</button></div><div class="dynamic-grid">`;
    if(type==='education') html+=input('Trường học','school',item.school)+input('Ngành học','major',item.major)+input('Thời gian','period',item.period)+input('GPA','gpa',item.gpa);
    if(type==='skills') html+=input('Tên kỹ năng','name',item.name)+input('Mức độ','level',item.level);
    if(type==='experience') html+=input('Công ty','company',item.company)+input('Vị trí','position',item.position)+input('Thời gian','period',item.period)+textarea('Mô tả','description',item.description);
    if(type==='projects') html+=input('Tên dự án','name',item.name)+input('Thời gian','period',item.period)+input('Vai trò','role',item.role)+input('Link','link',item.link)+input('Công nghệ (ngăn cách bằng dấu phẩy)','tech_stack',Array.isArray(item.tech_stack)?item.tech_stack.join(', '):item.tech_stack)+textarea('Mô tả dự án','description',item.description);
    if(type==='certificates') html+=input('Tên chứng chỉ','name',item.name)+input('Đơn vị cấp','issuer',item.issuer)+input('Ngày cấp / năm','date',item.date)+input('Mã chứng chỉ (nếu có)','credential_id',item.credential_id);
    return html+'</div></div>';
  }
  function render(type){const el=sections[type];if(!el)return;el.innerHTML=(data[type]||[]).map((x,i)=>renderItem(type,x,i)).join('');if(!data[type].length)el.innerHTML='<div class="empty-item">Chưa có mục nào. Bấm “+ Thêm” để thêm.</div>';}
  Object.keys(sections).forEach(render);
  document.querySelectorAll('[data-add]').forEach(btn=>btn.addEventListener('click',()=>{const type=btn.dataset.add;data[type].push(templates[type]());render(type);}));
  Object.keys(sections).forEach(type=>{
    sections[type].addEventListener('input',e=>{const field=e.target.closest('[data-key]');if(!field)return;const item=field.closest('.dynamic-item');data[type][Number(item.dataset.index)][field.dataset.key]=field.value;});
    sections[type].addEventListener('click',e=>{if(!e.target.classList.contains('remove-item'))return;const item=e.target.closest('.dynamic-item');data[type].splice(Number(item.dataset.index),1);render(type);});
  });
  const avatarInput=document.getElementById('avatarInput'), avatarPreview=document.getElementById('avatarPreview'), avatarStatus=document.getElementById('avatarStatus');
  if(avatarInput) avatarInput.addEventListener('change',async()=>{
    const file=avatarInput.files[0];if(!file)return;
    if(file.size>3*1024*1024){alert('Ảnh đại diện tối đa 3MB.');avatarInput.value='';return;}
    const fd=new FormData();fd.append('avatar',file);fd.append('old_avatar',data.personal.avatar||'');
    avatarStatus.textContent='Đang tải ảnh...';
    try{const res=await fetch('../api/upload-avatar.php',{method:'POST',body:fd});const raw=await res.text();let out;try{out=JSON.parse(raw)}catch(_){throw new Error('Máy chủ trả dữ liệu không hợp lệ.');}if(!res.ok||!out.success)throw new Error(out.message||'Tải ảnh thất bại.');data.personal.avatar=out.path;avatarPreview.src=out.path;avatarPreview.style.display='block';avatarStatus.textContent='Đã thêm ảnh đại diện.';}
    catch(err){avatarStatus.textContent=err.message;avatarInput.value='';}
  });
  function readBasic(){const get=n=>form.querySelector(`[name="${n}"]`)?.value.trim()||'';data.personal={...data.personal,full_name:get('full_name'),job_title:get('job_title'),email:get('email'),phone:get('phone'),address:get('address')};data.objective=get('objective');data.languages=get('languages').split(',').map(x=>x.trim()).filter(Boolean);}
  form.addEventListener('submit',async e=>{e.preventDefault();readBasic();const button=form.querySelector('button[type="submit"]');button.disabled=true;button.textContent='Đang lưu...';try{const payloadData={...data,projects:data.projects.map(project=>({...project,tech_stack:String(project.tech_stack||'').split(',').map(value=>value.trim()).filter(Boolean)}))};const payload={id:form.dataset.cvId||null,title:form.querySelector('[name="title"]').value.trim(),template_id:Number(form.querySelector('[name="template_id"]').value),data:payloadData};const response=await fetch('../api/save-cv.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(payload)});const raw=await response.text();let result;try{result=JSON.parse(raw)}catch(_){throw new Error('Phản hồi máy chủ không phải JSON. Kiểm tra Apache error.log.');}if(!response.ok||!result.success){const errors=Array.isArray(result.errors)?` ${result.errors.join(' ')}`:'';throw new Error(`${result.message||'Không thể lưu CV'}${errors}`);}window.location.href=result.redirect;}catch(error){alert(error.message);button.disabled=false;button.textContent='Lưu CV';}});
})();
