import assert from 'node:assert/strict'
import test from 'node:test'

import { readQuery, writeQuery } from '../../src/lib/filterQuery.js'

test('readQuery keeps only non-empty string values for requested keys', () => {
  const route = {
    query: {
      status: 'active',
      search: '',
      page: 2,
      tag: ['camera', 'lens'],
      ignored: 'value',
    },
  }

  assert.deepEqual(readQuery(route, ['status', 'search', 'page', 'tag']), { status: 'active' })
})

test('writeQuery removes empty values, stringifies values, and replaces the current query', () => {
  let destination
  const router = {
    replace(value) {
      destination = value
      return Promise.resolve()
    },
  }

  writeQuery(router, {}, { status: 'active', page: 2, search: '', optional: null })

  assert.deepEqual(destination, { query: { status: 'active', page: '2' } })
})
