import { describe, it, expect } from 'vitest'
import { formatTWD, toInt } from '../format'

describe('formatTWD（千分位顯示）', () => {
  it('整數加千分位', () => {
    expect(formatTWD(1234567)).toBe('1,234,567')
  })
  it('0 顯示為 0', () => {
    expect(formatTWD(0)).toBe('0')
  })
  it('null / undefined / 空字串回空字串', () => {
    expect(formatTWD(null)).toBe('')
    expect(formatTWD(undefined)).toBe('')
    expect(formatTWD('')).toBe('')
  })
})

describe('toInt（金額整數轉換）', () => {
  it('去掉逗號轉整數', () => {
    expect(toInt('1,234')).toBe(1234)
  })
  it('純整數原樣', () => {
    expect(toInt(5000)).toBe(5000)
  })
  it('無效輸入回 null', () => {
    expect(toInt('abc')).toBe(null)
    expect(toInt('')).toBe(null)
    expect(toInt(null)).toBe(null)
  })
})
