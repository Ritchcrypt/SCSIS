let url, userId, timer, controller, busy=false, stopped=true, retryAt=0;
function stop(){stopped=true;clearInterval(timer);controller?.abort();}
async function poll(){
    if(stopped)return;
    self.postMessage({type:'tick'});
    if(busy||Date.now()<retryAt)return;
    busy=true;const request=new AbortController();controller=request;
    const deadline=setTimeout(()=>request.abort(),10000);
    try{
        const response=await fetch(url,{credentials:'same-origin',cache:'no-store',signal:request.signal,headers:{Accept:'application/json','X-Requested-With':'XMLHttpRequest'}});
        if(stopped)return;
        if([401,403,419].includes(response.status)||response.redirected){stop();self.postMessage({type:'stop'});return;}
        if(response.status===429){retryAt=Date.now()+Math.max(5000,(Number(response.headers.get('Retry-After'))||15)*1000);return;}
        if(!response.ok||!response.headers.get('content-type')?.includes('application/json'))return;
        const payload=await response.json();
        if(stopped)return;
        if(String(payload?.user_id)!==userId){stop();self.postMessage({type:'stop'});return;}
        self.postMessage({type:'payload',payload});
    }catch{}finally{clearTimeout(deadline);busy=false;controller=undefined;}
}
self.onmessage=({data})=>{
    if(data?.type==='start'&&stopped){
        try{const target=new URL(data.url,self.location.origin);if(target.origin!==self.location.origin||!/^\d+$/.test(String(data.userId)))throw Error('Invalid notification source');url=target.href;userId=String(data.userId);}catch{self.postMessage({type:'stop'});return;}
        stopped=false;void poll();timer=setInterval(poll,2000);
    }else if(data?.type==='poll')void poll();
};
