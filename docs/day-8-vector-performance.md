# Day 8 – Embedding and pgvector Performance

## Overview

This document records the embedding and vector-search tests completed
for the AURA project on Day 8.

Document text was divided into chunks, converted into embedding vectors
and stored in PostgreSQL using the pgvector extension.

## Embedding configuration

- Model: `sentence-transformers/paraphrase-multilingual-MiniLM-L12-v2`
- Vector dimension: `384`
- Distance metric: cosine distance
- pgvector operator: `<=>`
- Database: PostgreSQL 16 with pgvector

The embedding model supports multilingual text, including Turkish.

## Functional embedding test

Three example chunks were embedded and stored for document ID 6:

1. A chunk about AURA document processing
2. A related chunk about artificial intelligence
3. An unrelated chunk about a football match

The cosine similarity query produced the following results:

| Chunk | Description | Similarity |
|---|---|---:|
| 0 | Reference AURA chunk | 1.000000 |
| 1 | Related artificial intelligence chunk | 0.236854 |
| 2 | Unrelated football chunk | -0.026310 |

The related chunk received a clearly higher similarity score than the
unrelated chunk. This result satisfies the functional acceptance
criterion for semantic similarity search.

## Automatic processing pipeline

The Laravel queue job was updated to run the complete document
processing pipeline:

```text
Document upload
    ↓
Laravel queue job
    ↓
POST /internal/documents/process
    ↓
Parse, clean and chunk document text
    ↓
POST /internal/documents/embed
    ↓
Generate 384-dimensional vectors
    ↓
Store chunks and embeddings in PostgreSQL
    ↓
Update document status to processed
```

A real DOCX document was processed through this pipeline successfully.

Test result:

- Document ID: `3`
- Document status: `processed`
- Processing error: `null`
- Saved chunk count: `2`
- Saved embedding count: `2`
- Minimum vector dimension: `384`
- Maximum vector dimension: `384`

## HNSW index

The following HNSW index was added to the `embedding` column:

```sql
CREATE INDEX document_chunks_embedding_hnsw_index
ON document_chunks
USING hnsw (embedding vector_cosine_ops)
WITH (m = 16, ef_construction = 64);
```

Index properties:

- Index type: `hnsw`
- Operator class: `vector_cosine_ops`
- HNSW `m`: `16`
- HNSW `ef_construction`: `64`

## Performance-test environment

- Test data: `1,000` document chunks
- Vector dimension: `384`
- Result limit: `5`
- Query type: cosine-distance search
- PostgreSQL command: `EXPLAIN (ANALYZE, BUFFERS)`

The search query ordered the chunks using the cosine-distance operator:

```sql
ORDER BY embedding <=> reference_embedding
LIMIT 5
```

## Performance results

| Execution plan | Approximate execution time |
|---|---:|
| Sequential scan | 1.263 ms |
| HNSW index scan | 0.601 ms |

In the controlled measurement, the HNSW index scan was approximately
`2.1` times faster. The measured execution time was reduced by
approximately `52%`.

Execution times may change depending on dataset size, hardware,
PostgreSQL cache state and query conditions.

## PostgreSQL planner observation

With only 1,000 rows, PostgreSQL normally preferred a sequential scan.
This is expected because scanning a small table can cost less than
using an approximate vector index.

To verify that the HNSW index was valid and measure its execution plan,
sequential scanning was temporarily disabled for the measurement
session:

```sql
SET enable_seqscan = off;
```

This setting was used only for the controlled test. It was not added
permanently to the database or application configuration.

With a larger production dataset, PostgreSQL can automatically choose
the HNSW index when the planner estimates that using the index is more
efficient.

## Conclusion

The Day 8 embedding and pgvector integration was completed
successfully.

The system can now:

- Convert document chunks into multilingual embedding vectors
- Store 384-dimensional vectors in PostgreSQL
- Perform cosine-similarity searches
- Distinguish related text from unrelated text
- Automatically process and embed documents through a Laravel queue
- Use an HNSW index for faster vector search
- Preserve embedding model files in a Docker volume

Both the functional similarity test and the controlled performance test
produced the expected results.