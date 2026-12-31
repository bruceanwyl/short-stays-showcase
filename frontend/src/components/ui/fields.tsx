"use client"
import * as React from "react"
import { Minus, Plus } from "lucide-react"
import { Button } from "./button"
import { Input } from "./input"
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from "./select"
import { cn } from "@/lib/utils"

const NONE="__short_stays_no_value__"
type OptionProps={value?:string|number;disabled?:boolean;children?:React.ReactNode}
/** The children describe choices; no native select is rendered. */
export function Choice({value,onValueChange,children,disabled,id,className, ...props}:{value:string|number|null|undefined;onValueChange:(v:string)=>void;children:React.ReactNode;disabled?:boolean;id?:string;className?:string; "aria-label"?:string}){
 const options=React.Children.toArray(children).filter(React.isValidElement) as React.ReactElement<OptionProps>[]
 const convert=(v:unknown)=>v===""||v==null?NONE:String(v)
 return <Select value={convert(value)} onValueChange={v=>onValueChange(v===NONE?"":v)} disabled={disabled}>
   <SelectTrigger id={id} className={cn("w-full bg-card",className)} {...props}><SelectValue placeholder="Select an option"/></SelectTrigger>
   <SelectContent position="popper">{options.map((o,i)=><SelectItem key={String(o.key??i)} value={convert(o.props.value??o.props.children)} disabled={o.props.disabled}>{o.props.children}</SelectItem>)}</SelectContent>
 </Select>
}
type NumericProps=Omit<React.ComponentProps<"input">,"type"|"onChange"|"step"|"value"> & {value:number|string;onValueChange:(v:string)=>void;precision?:0|2}
export function NumberStepper({value,onValueChange,min,max,disabled,className,id,precision=0, ...props}:NumericProps){
 const [draft,setDraft]=React.useState<string|null>(null)
 const format=(v:number|string)=>v===""?"":precision===2&&!Number.isInteger(Number(v))?Number(v).toFixed(2):String(v)
 const text=draft??format(value)
 const parsed=text===""?null:Number(text)
 const n=parsed!==null&&Number.isFinite(parsed)?parsed:null
 const floor=min===undefined?-Infinity:Number(min),ceiling=max===undefined?Infinity:Number(max)
 const deliver=(raw:string)=>{if(raw===""){onValueChange("");return}const v=Number(raw);if(Number.isFinite(v)&&(precision===2||Number.isInteger(v)))onValueChange(precision===2?String(Math.round(v*100)/100):String(v))}
 const step=(delta:number)=>{const next=Math.max(floor,Math.min(ceiling,(n??(Number.isFinite(floor)?floor:0))+delta));const rounded=precision===2?Math.round(next*100)/100:Math.round(next);if(draft!==null)setDraft(format(rounded));deliver(String(rounded))}
 const label=props["aria-label"]??(id||"value")
 return <div data-slot="number-stepper" className={cn("flex min-w-0 items-center rounded-md border border-input bg-card shadow-xs",disabled&&"opacity-50",className)}>
  <Button type="button" variant="ghost" size="icon-sm" className="shrink-0 rounded-r-none" aria-label={"Decrease "+label+" by 1"} disabled={disabled||n!==null&&n<=floor} onClick={()=>step(-1)}><Minus/></Button>
  <Input {...props} id={id} type="number" inputMode={precision===2?"decimal":"numeric"} value={text} min={min} max={max} step={precision===2?"any":1} disabled={disabled} className="h-11 min-w-0 border-0 px-1 text-center tabular-nums shadow-none [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none" onFocus={e=>{setDraft(e.target.value);props.onFocus?.(e)}} onChange={e=>{setDraft(e.target.value);deliver(e.target.value)}} onBlur={e=>{deliver(e.target.value);setDraft(null);props.onBlur?.(e)}} onKeyDown={e=>{if(e.key==="ArrowUp"||e.key==="ArrowDown"){e.preventDefault();step(e.key==="ArrowUp"?1:-1)}props.onKeyDown?.(e)}}/>
  <Button type="button" variant="ghost" size="icon-sm" className="shrink-0 rounded-l-none" aria-label={"Increase "+label+" by 1"} disabled={disabled||n!==null&&n>=ceiling} onClick={()=>step(1)}><Plus/></Button>
 </div>
}
